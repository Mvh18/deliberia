<?php

namespace App\Jobs;

use App\Actions\Problems\RegisterProblem;
use App\Enums\Difficulty;
use App\Enums\MetadataStatus;
use App\Integrations\Metadata\MetadataUnavailable;
use App\Integrations\Metadata\ProblemMetadataProvider;
use App\Models\Problem;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class FetchProblemMetadata implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $problemId) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function uniqueId(): string
    {
        return (string) $this->problemId;
    }

    /**
     * @throws MetadataUnavailable
     */
    public function handle(ProblemMetadataProvider $provider): void
    {
        $problem = Problem::find($this->problemId);

        if ($problem === null) {
            return;
        }

        $metadata = $provider->fetch($problem->slug);

        // Solo se rellenan los campos vacíos o provisionales: lo que el usuario editó a mano se respeta.
        if ($problem->title === '' || $problem->title === RegisterProblem::provisionalTitle($problem->slug)) {
            $problem->title = $metadata->title;
        }

        if ($problem->difficulty === null && $metadata->difficulty !== null) {
            $problem->difficulty = Difficulty::tryFrom($metadata->difficulty);
        }

        // La marca de pago solo sube: si el usuario la activó a mano, no se le quita.
        $problem->is_paid_only = $problem->is_paid_only || $metadata->isPaidOnly;
        $problem->metadata_status = MetadataStatus::Fetched;
        $problem->save();
    }

    /**
     * Se ejecuta cuando se agotan los reintentos: el problema sigue siendo editable a mano.
     */
    public function failed(?Throwable $exception = null): void
    {
        Problem::whereKey($this->problemId)->update(['metadata_status' => MetadataStatus::Failed]);
    }
}
