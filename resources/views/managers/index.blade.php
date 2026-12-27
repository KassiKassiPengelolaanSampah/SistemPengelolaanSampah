@extends('layouts.app')
@section('title', 'Pengelola & penugasan')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">KELOLA AKSES</span>
            <h1>Pengelola & penugasan</h1>
            <p class="muted">Setiap pengelola hanya mengakses bank yang ditugaskan.</p>
        </div><a class="button" href="{{ route('managers.create') }}">+ Tambah pengelola</a>
    </div>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pengelola</th>
                        <th>Email</th>
                        <th>Bank yang ditugaskan</th>
                        <th class="actions-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($managers as $manager)
                        <tr>
                            <td><strong>{{ $manager->name }}</strong></td>
                            <td>{{ $manager->email }}</td>
                            <td>{{ $manager->banks->pluck('name')->join(', ') ?: 'Belum ditugaskan' }}</td>
                            <td>
                                <a class="button button-secondary edit-button" href="{{ route('managers.edit', $manager) }}"
                                    title="Ubah pengelola" aria-label="Ubah pengelola {{ $manager->name }}">
                                    <x-workspace-icon name="edit" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada pengelola.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $managers->links() }}</div>
    </section>
@endsection
