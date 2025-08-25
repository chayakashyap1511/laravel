<?php
namespace App\Repositories;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Filters\UserFilterService;
use App\Traits\CommonRepository;

class UserRepository implements UserRepositoryInterface
{
    use CommonRepository;
    /**
     * Create a new class instance.
     */
    public function __construct(User $model, UserFilterService $filterService)
    {
        $this->model = $model;
        $this->setFilter($filterService);
    }
    public function findByEmail(string $email)
    {
        return $this->model->where('email', $email)->first();
    }
    public function findOrCreateUser($providerUser, $provider)
    {

        $user = $this->model->where('email', $providerUser->getEmail())->first();

        $isNew = false;

        if (! $user) {
            $user = $this->model->create([
                'name'          => $providerUser->getName(),
                'email'         => $providerUser->getEmail(),
                'profile_image' => $providerUser->getAvatar() ?? null,
                'provider'      => $provider,
                'provider_id'   => $providerUser->getId(),
            ]);
            $isNew = true;
        } else {
            $user->update([
                'provider'    => $provider,
                'provider_id' => $providerUser->getId(),
            ]);
        }

        return [$user, $isNew];
    }
    private function splitName(string $fullName): array
    {
        $parts = explode(' ', $fullName);
        return [
            'name'    => $parts[0] ?? '',
            'surname' => implode(' ', array_slice($parts, 1)) ?? '',
        ];
    }
    public function updateProfileImage(int $userId, string $profilePath): User
    {
        $user = $this->model->findOrFail($userId);

        $user->profile_image = $profilePath;
        $user->save();

        return $user;
    }

    public function deleteUser(int $id): bool
    {
        $user = $this->findById($id);
        \Log::info('User Found:', ['user' => $user]);

        if (! $user) {
            return false;
        }

        try {
            \DB::transaction(function () use ($user) {
                \Log::info('Deleting Owners...');
                $user->owner()->delete();

                \Log::info('Deleting Documents...');
                $user->document()->delete();

                \Log::info('Deleting Vehicles...');
                $user->vehicle()->get()->each->delete();

                \Log::info('Deleting User...');
                $user->delete();
            });

            return true;
        } catch (\Exception $e) {
            \Log::error('Delete transaction failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

}
