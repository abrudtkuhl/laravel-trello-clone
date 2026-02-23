<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User']
        );

        $board = Board::factory()->for($user)->create([
            'name' => 'Cloud Ideas',
            'position' => 1,
        ]);

        $lists = collect([
            ['name' => 'Top Voted', 'position' => 1],
            ['name' => 'Recent', 'position' => 2],
            ['name' => 'Under Review', 'position' => 3],
        ])->map(function (array $list) use ($board) {
            return BoardList::factory()
                ->for($board)
                ->create($list);
        });

        Card::factory()->for($lists[0], 'boardList')->create([
            'title' => 'Database migrations with lock-free execution',
            'description_json' => json_encode([
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            ['type' => 'text', 'text' => 'Goal: zero-downtime migrations with swap tables.'],
                        ],
                    ],
                    [
                        'type' => 'bulletList',
                        'content' => [
                            ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'No table locks']]]]],
                            ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Automatic rollback plan']]]]],
                        ],
                    ],
                ],
            ]),
            'position' => 1,
        ]);

        Card::factory()->for($lists[0], 'boardList')->create([
            'title' => 'API documentation generation with OpenAPI support',
            'description_json' => json_encode([
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            ['type' => 'text', 'text' => 'Generate a living spec from routes and validation.'],
                        ],
                    ],
                    [
                        'type' => 'codeBlock',
                        'attrs' => ['language' => 'bash'],
                        'content' => [
                            ['type' => 'text', 'text' => 'php artisan spec:generate'],
                        ],
                    ],
                ],
            ]),
            'position' => 2,
        ]);

        Card::factory()->for($lists[1], 'boardList')->create([
            'title' => 'Infrastructure management with automation tools',
            'description_json' => json_encode([
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            ['type' => 'text', 'text' => 'Replace manual cert rotation with automated renewals.'],
                        ],
                    ],
                    [
                        'type' => 'blockquote',
                        'content' => [
                            [
                                'type' => 'paragraph',
                                'content' => [
                                    ['type' => 'text', 'text' => 'Less risk, fewer alerts.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ]),
            'position' => 1,
        ]);

        Card::factory()->for($lists[1], 'boardList')->create([
            'title' => 'File storage with automatic compression',
            'description_json' => json_encode([
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            ['type' => 'text', 'text' => 'Compress blobs on upload, keep metadata untouched.'],
                        ],
                    ],
                ],
            ]),
            'position' => 2,
        ]);

        Card::factory()->for($lists[2], 'boardList')->create([
            'title' => 'Error tracking with context-aware alerting',
            'description_json' => json_encode([
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            ['type' => 'text', 'text' => 'Alerts should include request, user, and deploy context.'],
                        ],
                    ],
                ],
            ]),
            'position' => 1,
        ]);
    }
}
