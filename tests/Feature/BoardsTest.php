<?php

use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\User;
use Livewire\Livewire;

it('creates boards from the boards page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::boards.index')
        ->set('newBoardName', 'Cloud Ideas')
        ->call('createBoard');

    expect(Board::query()->where('user_id', $user->id)->where('name', 'Cloud Ideas')->exists())
        ->toBeTrue();
});

it('creates lists and cards from a board', function () {
    $user = User::factory()->create();
    $board = Board::factory()->for($user)->create();
    $this->actingAs($user);

    Livewire::test('pages::boards.show', ['board' => $board])
        ->set('newListName', 'Backlog')
        ->call('createList');

    $list = BoardList::query()->where('board_id', $board->id)->where('name', 'Backlog')->firstOrFail();

    Livewire::test('pages::boards.show', ['board' => $board])
        ->set("newCardTitles.{$list->id}", 'First card')
        ->call('createCard', $list->id);

    expect(Card::query()->where('board_list_id', $list->id)->where('title', 'First card')->exists())
        ->toBeTrue();
});

it('edits cards from the board editor', function () {
    $user = User::factory()->create();
    $board = Board::factory()->for($user)->create();
    $list = BoardList::factory()->for($board)->create();
    $card = Card::factory()->for($list, 'boardList')->create();
    $this->actingAs($user);

    $content = json_encode([
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => 'Shipped'],
                ],
            ],
        ],
    ]);

    Livewire::test('pages::boards.show', ['board' => $board])
        ->call('editCard', $card->id)
        ->set('editingCardTitle', 'Updated card')
        ->set('editingCardJson', $content)
        ->call('saveCard');

    expect($card->refresh()->title)->toBe('Updated card');
    expect($card->description_json)->toBe($content);
});
