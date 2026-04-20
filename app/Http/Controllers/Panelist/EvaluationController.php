<?php

namespace App\Http\Controllers\Panelist;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Panelist;
use App\Models\ResearchGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationController extends Controller
{
    protected function getPanelistOrRedirect(Request $request)
    {
        $panelist = Panelist::with('rooms')->find(session('panelist_id'));

        if (!$panelist) {
            $request->session()->forget(['panelist_id', 'panelist_name']);

            return redirect()
                ->route('panelist.login')
                ->with('error', 'Your session is invalid. Please log in again.');
        }

        return $panelist;
    }

    protected function getAssignedRoom($panelist)
    {
        return $panelist->rooms()->first();
    }

    public function storeOrUpdate(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        $activeGroup = ResearchGroup::query()
            ->with('groupMembers')
            ->where('assigned_room_id', $room->id)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->orderByRaw("CASE WHEN presentation_status = 'ongoing' THEN 0 ELSE 1 END")
            ->first();

        if (!$activeGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'Evaluation is only available for the current active group.');
        }

        $members = $activeGroup->groupMembers ?? collect();

        if ($members->isEmpty()) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No group members found for the active group.');
        }

        $criteria = ['Content', 'Delivery', 'Response'];

        $rules = [
            'remarks' => ['nullable', 'string'],
            'scores' => ['required', 'array'],
        ];

        foreach ($members as $member) {
            foreach ($criteria as $criterion) {
                $rules["scores.{$member->id}.{$criterion}"] = ['required', 'numeric', 'min:1', 'max:5'];
            }
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $panelist, $room, $activeGroup, $members, $criteria) {
            $totalScore = 0;
            $scoreCount = 0;

            foreach ($members as $member) {
                foreach ($criteria as $criterion) {
                    $score = (float) data_get($validated, "scores.{$member->id}.{$criterion}");
                    $totalScore += $score;
                    $scoreCount++;
                }
            }

            $averageScore = $scoreCount > 0 ? round($totalScore / $scoreCount, 2) : 0;

            $evaluation = Evaluation::query()->updateOrCreate(
                [
                    'research_group_id' => $activeGroup->id,
                    'panelist_id' => $panelist->id,
                ],
                [
                    'room_id' => $room->id,
                    'total_score' => $averageScore,
                    'remarks' => $validated['remarks'] ?? null,
                    'evaluated_at' => now(),
                ]
            );

            EvaluationScore::query()
                ->where('evaluation_id', $evaluation->id)
                ->delete();

            foreach ($members as $member) {
                foreach ($criteria as $criterion) {
                    EvaluationScore::query()->create([
                        'evaluation_id' => $evaluation->id,
                        'group_member_id' => $member->id,
                        'criterion_name' => $criterion,
                        'score' => data_get($validated, "scores.{$member->id}.{$criterion}"),
                    ]);
                }
            }
        });

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Evaluation saved successfully.');
    }
}