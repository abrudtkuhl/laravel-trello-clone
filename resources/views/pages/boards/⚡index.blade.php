<?php

use App\Models\Board;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Boards')] class extends Component
{
    public string $newBoardName = '';

    public function createBoard(): void
    {
        $validated = $this->validate([
            'newBoardName' => ['required', 'string', 'max:80'],
        ]);

        $position = Board::query()
            ->where('user_id', auth()->id())
            ->max('position') ?? 0;

        auth()->user()->boards()->create([
            'name' => $validated['newBoardName'],
            'position' => $position + 1,
        ]);

        $this->newBoardName = '';
    }

    public function getBoardsProperty(): Collection
    {
        return Board::query()
            ->where('user_id', auth()->id())
            ->orderBy('position')
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
?>

<div class="px-6 py-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-xs uppercase tracking-[0.2em] text-emerald-400/80">
                <span class="h-[1px] w-6 bg-emerald-400/70"></span>
                Boards
            </div>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-white">Command center</h1>
            <p class="mt-2 text-sm text-zinc-400">Spin up boards, stack lists, ship cards. Clean and fast.</p>
        </div>

        <form wire:submit.prevent="createBoard" class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-end">
            <flux:field class="sm:w-72">
                <flux:label>New board</flux:label>
                <flux:input
                    wire:model.live="newBoardName"
                    type="text"
                    placeholder="Cloud Ideas"
                    class="bg-zinc-950/70 text-white placeholder:text-zinc-600"
                />
                <flux:error name="newBoardName" />
            </flux:field>
            <flux:button variant="primary" type="submit" class="h-10 px-4">Create board</flux:button>
        </form>
    </div>

    <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->boards as $board)
            <a
                wire:key="board-{{ $board->id }}"
                href="{{ route('boards.show', $board) }}"
                wire:navigate
                class="group relative overflow-hidden rounded-xl border border-zinc-800 bg-zinc-950/70 p-5 transition hover:border-emerald-500/60 hover:shadow-[0_0_0_1px_rgba(16,185,129,0.4)]"
            >
                <div class="absolute inset-0 opacity-0 transition group-hover:opacity-100">
                    <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/10 via-transparent to-transparent"></div>
                </div>
                <div class="relative">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-white">{{ $board->name }}</h2>
                        <span class="rounded-full border border-emerald-500/30 px-2 py-0.5 text-[10px] uppercase tracking-[0.2em] text-emerald-400">Active</span>
                    </div>
                    <div class="mt-3 text-xs text-zinc-500">Last updated {{ $board->updated_at->diffForHumans() }}</div>
                </div>
            </a>
        @empty
                <div class="rounded-xl border border-dashed border-zinc-800 bg-zinc-950/40 p-8 text-center text-sm text-zinc-500">
                    No boards yet. Create one and start shipping.
                </div>
        @endforelse
    </div>
</div>
