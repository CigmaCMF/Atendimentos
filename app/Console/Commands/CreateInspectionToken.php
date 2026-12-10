<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateInspectionToken extends Command
{
    protected $signature = 'api:inspection-token {--days=7 : Expiry in days, maximum 30} {--revoke : Revoke existing inspection tokens without issuing a replacement}';

    protected $description = 'Create/rotate the dedicated read-only Claude token; write the secret to a private file.';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);
        if ($days === false || $days < 1 || $days > 30) {
            $this->error('Choose an expiry between 1 and 30 days.');

            return self::FAILURE;
        }
        $path = config('api-client.inspection_token_file');
        $user = User::query()->where('username', config('api-client.inspection_username'))->first();
        if ($user && ($user->password !== null || $user->email !== null || $user->is_operator || $user->roles()->exists())) {
            $this->error('The claude username already belongs to an application account. No changes were made.');

            return self::FAILURE;
        }
        if ($this->option('revoke')) {
            $user?->tokens()->where('name', 'claude-inspection')->delete();
            if (is_file($path)) {
                unlink($path);
            }
            $this->info('Inspection tokens revoked.');

            return self::SUCCESS;
        }
        DB::transaction(function () use ($user, $days, $path): void {
            $user ??= User::query()->create(['username' => config('api-client.inspection_username'), 'name' => 'Claude — inspeção da API']);
            $user->active = true;
            $user->save();
            $token = $user->createToken('claude-inspection', ['inspection:read'], now()->addDays($days));
            $directory = dirname($path);
            if (! is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
            $temporary = tempnam($directory, 'inspection-');
            if ($temporary === false || ! chmod($temporary, 0600) || file_put_contents($temporary, $token->plainTextToken) === false || ! rename($temporary, $path)) {
                throw new \RuntimeException('Could not write the private token file.');
            }
            $user->tokens()->where('name', 'claude-inspection')->where('id', '!=', $token->accessToken->id)->delete();
            DB::table('audit_logs')->insert(['actor_user_id' => $user->id, 'action' => 'api.inspection.token_issued', 'metadata' => json_encode(['token_id' => $token->accessToken->id, 'days' => $days]), 'created_at' => now()]);
        });
        $this->info('Read-only token created. Expires in '.$days.' days. Secret file: '.$path);

        return self::SUCCESS;
    }
}
