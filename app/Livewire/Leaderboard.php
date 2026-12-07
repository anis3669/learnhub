<?php

namespace App\Livewire;

use App\Models\User;
use Livewire\Component;

class Leaderboard extends Component
{
    public function getLeaderboardProperty()
    {
        $students = User::role('student')
            ->select('id', 'name', 'points')
            ->get();

        $data = $students->map(function ($student) {
            return [
                'id' => $student->id,
                'name' => $student->name,
                'score' => (int) ($student->points ?? 0),
            ];
        })->sortByDesc('score')->values()->toArray();

        return $data;
    }

    public function render()
    {
        return view('livewire.leaderboard', [
            'leaderboard' => $this->leaderboard,   // ← This is the important line
        ]);
    }
}
