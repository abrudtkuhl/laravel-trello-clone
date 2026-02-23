<?php

use App\Models\Board;
use App\Models\Card;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Board')] class extends Component
{
    public Board $board;

    public string $newListName = '';

    public array $newCardTitles = [];

    public bool $showCardEditor = false;

    public ?int $editingCardId = null;

    public string $editingCardTitle = '';

    public string $editingCardJson = '';

    public function mount(Board $board): void
    {
        if ($board->user_id !== auth()->id()) {
            abort(404);
        }

        $this->board = $board;
    }

    public function getListsProperty(): Collection
    {
        return $this->board->lists()
            ->with(['cards' => fn ($query) => $query->orderBy('position')])
            ->orderBy('position')
            ->get();
    }

    public function createList(): void
    {
        $validated = $this->validate([
            'newListName' => ['required', 'string', 'max:60'],
        ]);

        $position = $this->board->lists()->max('position') ?? 0;

        $this->board->lists()->create([
            'name' => $validated['newListName'],
            'position' => $position + 1,
        ]);

        $this->newListName = '';
    }

    public function createCard(int $listId): void
    {
        $validated = $this->validate([
            "newCardTitles.$listId" => ['required', 'string', 'max:120'],
        ]);

        $list = $this->board->lists()->whereKey($listId)->firstOrFail();
        $position = $list->cards()->max('position') ?? 0;

        $list->cards()->create([
            'title' => $validated['newCardTitles'][$listId],
            'position' => $position + 1,
        ]);

        $this->newCardTitles[$listId] = '';
    }

    public function editCard(int $cardId): void
    {
        $card = $this->cardQuery()->whereKey($cardId)->firstOrFail();

        $this->editingCardId = $card->id;
        $this->editingCardTitle = $card->title;
        $this->editingCardJson = $card->description_json ?? '';
        $this->showCardEditor = true;

        $this->dispatch('card-editor-opened', content: $this->editingCardJson);
    }

    public function saveCard(): void
    {
        if (! $this->editingCardId) {
            return;
        }

        $validated = $this->validate([
            'editingCardTitle' => ['required', 'string', 'max:120'],
            'editingCardJson' => ['nullable', 'string', 'max:60000'],
        ]);

        $card = $this->cardQuery()->whereKey($this->editingCardId)->firstOrFail();
        $description = trim($validated['editingCardJson'] ?? '');

        $card->update([
            'title' => $validated['editingCardTitle'],
            'description_json' => $description === '' ? null : $description,
        ]);

        $this->resetEditor();
    }

    public function closeCardEditor(): void
    {
        $this->resetEditor();
    }

    protected function cardQuery(): Builder
    {
        return Card::query()->whereHas('boardList', function (Builder $query) {
            $query->where('board_id', $this->board->id);
        });
    }

    protected function resetEditor(): void
    {
        $this->showCardEditor = false;
        $this->editingCardId = null;
        $this->editingCardTitle = '';
        $this->editingCardJson = '';

        $this->dispatch('card-editor-closed');
    }
}
?>

<div class="px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-xs uppercase tracking-[0.2em] text-emerald-400/80">
                <span class="h-[1px] w-6 bg-emerald-400/70"></span>
                Board
            </div>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-white">{{ $board->name }}</h1>
            <p class="mt-2 text-sm text-zinc-400">Drop lists, punch in cards, stay locked in.</p>
        </div>

        <flux:button variant="ghost" href="{{ route('boards.index') }}" wire:navigate class="h-10 px-4">
            Back to boards
        </flux:button>
    </div>

    <form wire:submit.prevent="createList" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
        <flux:field class="sm:w-72">
            <flux:label>New list</flux:label>
            <flux:input
                wire:model.live="newListName"
                type="text"
                placeholder="Ideas"
                class="bg-zinc-950/70 text-white placeholder:text-zinc-600"
            />
            <flux:error name="newListName" />
        </flux:field>
        <flux:button variant="primary" class="h-10 px-4">Add list</flux:button>
    </form>

    <div class="mt-8 flex gap-4 overflow-x-auto pb-6">
        @forelse ($this->lists as $list)
            <section
                wire:key="list-{{ $list->id }}"
                class="flex w-80 shrink-0 flex-col gap-4 rounded-xl border border-zinc-800 bg-zinc-950/70 p-4"
            >
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-400">{{ $list->name }}</h2>
                    <span class="text-xs text-zinc-500">{{ $list->cards->count() }} cards</span>
                </div>

                <div class="grid gap-3">
                    @forelse ($list->cards as $card)
                        <button
                            wire:key="card-{{ $card->id }}"
                            type="button"
                            wire:click="editCard({{ $card->id }})"
                            class="group rounded-lg border border-zinc-800 bg-zinc-950/70 p-4 text-left transition hover:border-emerald-500/60"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-semibold text-white">{{ $card->title }}</h3>
                                <span class="rounded-full border border-zinc-700 px-2 py-0.5 text-[10px] uppercase tracking-[0.2em] text-zinc-500">Edit</span>
                            </div>
                            <p class="mt-2 text-xs text-zinc-500">
                                {{ $card->description_json ? 'Rich note attached' : 'No description yet' }}
                            </p>
                        </button>
                    @empty
                        <div class="rounded-lg border border-dashed border-zinc-800 bg-zinc-950/40 p-4 text-xs text-zinc-500">
                            No cards yet. Add one and move.
                        </div>
                    @endforelse
                </div>

                <form wire:submit.prevent="createCard({{ $list->id }})" class="mt-auto grid gap-2">
                    <flux:input
                        wire:model.live="newCardTitles.{{ $list->id }}"
                        type="text"
                        placeholder="New card title"
                        class="bg-zinc-950/70 text-white placeholder:text-zinc-600"
                    />
                    <flux:error name="newCardTitles.{{ $list->id }}" />
                    <flux:button variant="ghost" class="h-9 justify-center">Add card</flux:button>
                </form>
            </section>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-800 bg-zinc-950/40 p-8 text-sm text-zinc-500">
                Create a list to start adding cards.
            </div>
        @endforelse
    </div>

    <flux:modal wire:model="showCardEditor" class="card-editor-modal w-[95vw] max-w-[1400px]">
        <div class="space-y-6 rounded-2xl border border-emerald-500/20 bg-zinc-950/95 p-6 text-zinc-100 shadow-[0_0_0_1px_rgba(16,185,129,0.25),_0_30px_80px_rgba(0,0,0,0.45)]">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-emerald-500/10 pb-4">
                <div>
                    <div class="text-xs uppercase tracking-[0.2em] text-emerald-400/70">Editor</div>
                    <flux:heading size="lg" class="mt-2 text-white">Edit card</flux:heading>
                    <p class="mt-1 text-sm text-zinc-500">Block-based notes, JSON stored.</p>
                </div>
                <flux:button variant="ghost" wire:click="closeCardEditor" class="h-9">Close</flux:button>
            </div>

            <form wire:submit.prevent="saveCard" class="grid gap-6">
                <flux:field>
                    <flux:label>Title</flux:label>
                    <flux:input
                        wire:model.live="editingCardTitle"
                        type="text"
                        class="!bg-zinc-950/70 !text-zinc-100 !border-zinc-800 placeholder:!text-zinc-600"
                    />
                    <flux:error name="editingCardTitle" />
                </flux:field>

                <div class="grid gap-6">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="text-xs uppercase tracking-[0.2em] text-zinc-500">Editor</div>
                            <div class="text-[11px] uppercase tracking-[0.2em] text-emerald-400/60">Rich text</div>
                        </div>
                        <input type="hidden" wire:model="editingCardJson" />
                        <div
                            data-card-editor
                            wire:ignore
                            class="min-h-[28rem] rounded-lg border border-emerald-500/15 bg-gradient-to-br from-zinc-950 via-zinc-950/90 to-zinc-900/60 p-5 cursor-text shadow-[inset_0_0_0_1px_rgba(0,0,0,0.4)]"
                            tabindex="0"
                        ></div>
                        <flux:error name="editingCardJson" />
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-emerald-500/10 pt-4">
                    <flux:button variant="ghost" wire:click="closeCardEditor">Cancel</flux:button>
                    <flux:button variant="primary" type="submit" class="shadow-[0_0_0_1px_rgba(16,185,129,0.4)]">Save card</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>

@once
    <script>
        let editorModulesPromise = null;

        const loadEditorModules = () => {
            if (!editorModulesPromise) {
                editorModulesPromise = Promise.all([
                    import('https://esm.sh/@tiptap/core@2.6.5?bundle'),
                    import('https://esm.sh/@tiptap/starter-kit@2.6.5?bundle'),
                    import('https://esm.sh/@tiptap/extension-placeholder@2.6.5?bundle'),
                ]).then(([core, starterKit, placeholder]) => ({
                    Editor: core.Editor,
                    StarterKit: starterKit.default,
                    Placeholder: placeholder.default,
                }));
            }

            return editorModulesPromise;
        };

        const editorSelector = '[data-card-editor]';
        let editor = null;
        let saveTimer = null;

        const defaultDocument = {
            type: 'doc',
            content: [
                {
                    type: 'paragraph',
                    content: [{ type: 'text', text: '' }],
                },
            ],
        };

        const createEditor = async (element) => {
            const { Editor, StarterKit, Placeholder } = await loadEditorModules();

            if (editor) {
                editor.destroy();
            }

            editor = new Editor({
                element,
                extensions: [
                    StarterKit,
                    Placeholder.configure({
                        placeholder: 'Describe the task...'
                    }),
                ],
                content: defaultDocument,
                editorProps: {
                    attributes: {
                        class: 'prose prose-invert max-w-none focus:outline-none min-h-[22rem] text-sm',
                    },
                },
                onUpdate: ({ editor }) => {
                    const root = element.closest('[wire\\:id]');
                    if (!root || !window.Livewire) {
                        return;
                    }

                    const component = window.Livewire.find(root.getAttribute('wire:id'));
                    if (!component) {
                        return;
                    }

                    clearTimeout(saveTimer);
                    saveTimer = setTimeout(() => {
                        component.set('editingCardJson', JSON.stringify(editor.getJSON()));
                    }, 200);
                },
            });
        };

        const ensureEditor = async () => {
            const element = document.querySelector(editorSelector);
            if (!element) {
                return;
            }

            if (!editor) {
                await createEditor(element);
            }
        };

        const hydrateFromContent = async (content) => {
            await ensureEditor();

            if (!editor) {
                return;
            }

            const json = content && content.length ? JSON.parse(content) : defaultDocument;
            editor.commands.setContent(json);
            editor.commands.focus('end');
        };

        document.addEventListener('DOMContentLoaded', () => {
            ensureEditor();
        });

        document.addEventListener('livewire:navigated', () => {
            ensureEditor();
        });

        document.addEventListener('card-editor-opened', (event) => {
            setTimeout(() => {
                hydrateFromContent(event.detail?.content ?? '');
            }, 50);
        });

        document.addEventListener('card-editor-closed', () => {
            if (editor) {
                editor.commands.setContent(defaultDocument);
            }
        });

        document.addEventListener('click', (event) => {
            const element = event.target.closest(editorSelector);
            if (!element) {
                return;
            }

            ensureEditor();

            if (editor) {
                editor.commands.focus('end');
            }
        });
    </script>
@endonce
