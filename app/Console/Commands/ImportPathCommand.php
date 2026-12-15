<?php

namespace App\Console\Commands;

use App\Actions\Paths\ImportLearningPath;
use App\Enums\ConceptKind;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ImportPathCommand extends Command
{
    private const MAX_BYTES = 2_000_000;

    /**
     * @var string
     */
    protected $signature = 'deliberia:path:import
        {file : JSON file with the path (see docs/examples/path-import.example.json)}
        {--user= : Email of the user who will own the path}';

    /**
     * @var string
     */
    protected $description = 'Import a learning path from a JSON file (videos and problems grouped by concept)';

    public function handle(ImportLearningPath $import): int
    {
        $email = $this->option('user');

        if (! is_string($email) || $email === '') {
            $this->components->error('Indica el usuario con --user=<email>.');

            return self::FAILURE;
        }

        $user = User::where('email', mb_strtolower(trim($email)))->first();

        if ($user === null) {
            $this->components->error("No existe ningún usuario con el email {$email}.");

            return self::FAILURE;
        }

        $data = $this->readFile((string) $this->argument('file'));

        if ($data === null) {
            return self::FAILURE;
        }

        $result = $import->handle($user, $data);

        $this->table(
            ['', 'Creados', 'Reutilizados'],
            collect([
                'paths' => 'Rutas',
                'concepts' => 'Conceptos',
                'videos' => 'Videos',
                'problems' => 'Problemas',
                'path_items' => 'Elementos de la ruta',
            ])->map(fn (string $label, string $key): array => [$label, $result->createdCount($key), $result->reusedCount($key)])->values()->all(),
        );

        foreach ($result->rejected() as $rejected) {
            $this->components->warn("Rechazada: {$rejected['url']} — {$rejected['reason']}");
        }

        $count = count($result->rejected());
        $this->components->info($count === 0 ? 'Importación completada.' : "Importación completada con {$count} URL(s) rechazada(s).");

        return self::SUCCESS;
    }

    /**
     * Lee y valida la estructura del archivo. Las URLs no se validan aquí: se rechazan una a una.
     *
     * @return array{name: string, description?: string|null, groups: list<array{concept: string, kind?: string|null, items: list<array{url: string}>}>}|null
     */
    private function readFile(string $file): ?array
    {
        if (! is_file($file) || ! is_readable($file)) {
            $this->components->error("No se puede leer el archivo {$file}.");

            return null;
        }

        if (filesize($file) > self::MAX_BYTES) {
            $this->components->error('El archivo es demasiado grande (máximo 2 MB).');

            return null;
        }

        $data = json_decode((string) file_get_contents($file), true);

        if (! is_array($data)) {
            $this->components->error('El archivo no es un JSON válido.');

            return null;
        }

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'groups' => ['required', 'array', 'min:1', 'max:200'],
            'groups.*.concept' => ['required', 'string', 'max:120'],
            'groups.*.kind' => ['nullable', Rule::enum(ConceptKind::class)],
            'groups.*.items' => ['required', 'array', 'max:1000'],
            'groups.*.items.*.url' => ['required', 'string', 'max:2048'],
        ]);

        if ($validator->fails()) {
            $this->components->error('La estructura del archivo no es válida:');

            foreach ($validator->errors()->all() as $message) {
                $this->line("  - {$message}");
            }

            return null;
        }

        /** @var array{name: string, description?: string|null, groups: list<array{concept: string, kind?: string|null, items: list<array{url: string}>}>} */
        return $validator->validated();
    }
}
