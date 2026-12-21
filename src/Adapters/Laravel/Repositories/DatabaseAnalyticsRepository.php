<?php

declare(strict_types=1);

namespace Pan\Adapters\Laravel\Repositories;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;
use Pan\Contracts\AnalyticsRepository;
use Pan\Enums\EventType;
use Pan\PanConfiguration;
use Pan\ValueObjects\Analytic;

/**
 * @internal
 */
final readonly class DatabaseAnalyticsRepository implements AnalyticsRepository
{
    /**
     * Creates a new analytics repository instance.
     */
    public function __construct(
        private DatabaseManager $databaseManager,
        private PanConfiguration $config
    ) {}

    /**
     * Returns all analytics.
     *
     * @return array<int, Analytic>
     */
    public function all(): array
    {
        /** @var Collection<int, object{id: int|string, name: string, impressions: int|string, hovers: int|string, clicks: int|string}> $rows */
        $rows = $this->connection()->table('pan_analytics')->get();

        return $rows->map(fn (object $analytic): Analytic => new Analytic(
            id: (int) $analytic->id,
            name: $analytic->name,
            impressions: (int) $analytic->impressions,
            hovers: (int) $analytic->hovers,
            clicks: (int) $analytic->clicks,
        ))->all();
    }

    /**
     * Increments the given event for the given analytic.
     */
    public function increment(string $name, EventType $event): void
    {
        [
            'allowed_analytics' => $allowedAnalytics,
            'max_analytics' => $maxAnalytics,
        ] = $this->config->toArray();

        if (count($allowedAnalytics) > 0 && ! in_array($name, $allowedAnalytics, true)) {
            return;
        }

        $connection = $this->connection();

        if ($connection->table('pan_analytics')->where('name', $name)->count() === 0) {
            if ($connection->table('pan_analytics')->count() < $maxAnalytics) {
                $connection->table('pan_analytics')->insert(['name' => $name, $event->column() => 1]);
            }

            return;
        }

        $connection->table('pan_analytics')->where('name', $name)->increment($event->column());
    }

    /**
     * Flush all analytics.
     */
    public function flush(): void
    {
        $this->connection()->table('pan_analytics')->truncate();
    }

    /**
     * Resolve the database connection.
     */
    private function connection(): Connection
    {
        return $this->databaseManager->connection($this->config->getDatabaseConnection());
    }

    /**
     * Delete a specific analytic by ID.
     */
    public function delete(int $id): int
    {
        return $this->connection()->table('pan_analytics')->where('id', $id)->delete();
    }
}
