<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, Project $project)
    {
        // Hanya klien pemilik proyek yang boleh menilai
        abort_unless($project->client_id === auth()->id(), 403);

        // Proyek harus sudah punya pemenang
        $winner = $project->winnerBid;
        if (! $winner) {
            return back()->withErrors(['bintang' => 'Proyek ini belum punya pemenang.']);
        }

        // Satu proyek hanya boleh dinilai satu kali
        if ($project->rating) {
            return back()->withErrors(['bintang' => 'Proyek ini sudah dinilai.']);
        }

        // Validasi input (anti data sembarangan)
        $data = $request->validate([
            'bintang'  => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ]);

        // Eloquent create (anti SQL Injection)
        Rating::create([
            'project_id'   => $project->id,
            'client_id'    => auth()->id(),
            'developer_id' => $winner->developer_id,
            'bintang'      => $data['bintang'],
            'komentar'     => $data['komentar'] ?? null,
        ]);

        return redirect()->route('projects.show', $project);
    }
}
