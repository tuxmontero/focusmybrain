<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Roadmap;
use Illuminate\Database\Seeder;

class DemoRoadmapSeeder extends Seeder
{
    public function run(): void
    {
        if (Roadmap::query()->where('title', 'Mi ruta SRE 2027')->exists()) {
            return;
        }

        $roadmap = Roadmap::query()->create([
            'title' => 'Mi ruta SRE 2027',
            'color' => '1',
            'is_active' => ! Roadmap::query()->where('is_active', true)->exists(),
        ]);

        $phases = [
            [
                'title' => 'Fundamentos de Linux',
                'color' => '1',
                'due_in_days' => -4,
                'children' => [
                    [
                        'title' => 'Sistema y procesos',
                        'children' => [
                            ['title' => 'systemd: units, timers, journalctl', 'done_days_ago' => 9],
                            ['title' => 'Procesos, señales y cgroups', 'done_days_ago' => 8],
                        ],
                    ],
                    [
                        'title' => 'Almacenamiento',
                        'children' => [
                            ['title' => 'LVM y sistemas de archivos', 'done_days_ago' => 6],
                            ['title' => 'Lab: ampliar un volumen en caliente', 'done_days_ago' => 5],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Redes',
                'color' => '2',
                'due_in_days' => 6,
                'children' => [
                    ['title' => 'Modelo TCP/IP repasado', 'done_days_ago' => 3],
                    ['title' => 'DNS a fondo: dig, TTL, resolvers', 'done_days_ago' => 1],
                    ['title' => 'iptables / nftables', 'done_days_ago' => 0, 'done_hours_ago' => 3],
                    [
                        'title' => 'Troubleshooting',
                        'children' => [
                            ['title' => 'tcpdump: capturar el tráfico de un curl'],
                            ['title' => 'Lab: diagnosticar latencia'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Contenedores y Kubernetes',
                'color' => '3',
                'due_in_days' => 30,
                'children' => [
                    ['title' => 'Docker: imágenes multi-stage'],
                    [
                        'title' => 'Kubernetes',
                        'children' => [
                            ['title' => 'Pods, Deployments, Services'],
                            ['title' => 'Ingress y NetworkPolicies'],
                            ['title' => 'RBAC'],
                            ['title' => 'Simulacro de examen CKA'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Infraestructura como código',
                'color' => '4',
                'due_in_days' => 55,
                'children' => [
                    ['title' => 'Terraform: state y módulos'],
                    ['title' => 'Ansible: roles e idempotencia'],
                ],
            ],
            [
                'title' => 'Observabilidad',
                'color' => '5',
                'due_in_days' => 80,
                'children' => [
                    ['title' => 'Prometheus y PromQL'],
                    ['title' => 'Grafana: dashboards y alertas'],
                    ['title' => 'SLOs y error budgets'],
                ],
            ],
        ];

        foreach ($phases as $sort => $phase) {
            $this->createItem($roadmap, $phase, null, $sort);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createItem(Roadmap $roadmap, array $data, ?int $parentId, int $sort): Item
    {
        $doneAt = null;

        if (array_key_exists('done_days_ago', $data)) {
            $doneAt = now()
                ->subDays((int) $data['done_days_ago'])
                ->subHours((int) ($data['done_hours_ago'] ?? 0));
        }

        $dueDate = isset($data['due_in_days'])
            ? now()->addDays((int) $data['due_in_days'])->toDateString()
            : null;

        $item = Item::query()->create([
            'roadmap_id' => $roadmap->id,
            'parent_id' => $parentId,
            'title' => $data['title'],
            'sort' => $sort,
            'due_date' => $dueDate,
            'color' => $data['color'] ?? null,
            'done_at' => $doneAt,
        ]);

        foreach ($data['children'] ?? [] as $childSort => $child) {
            $this->createItem($roadmap, $child, $item->id, $childSort);
        }

        return $item;
    }
}
