<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateProfileImageRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserCollection;
use App\Http\Resources\UserResource;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Traits\AccessTrait;
use Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    use AccessTrait;

    public function __construct(private readonly UserRepositoryInterface $userRepository)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->validate([
                'search'    => 'sometimes|string|max:100',
                'sort'      => 'sometimes|string',
                'per_page'  => 'sometimes|integer|min:1|max:100',
                'user_type' => 'sometimes|string',
            ]);

            if (isset($filters['user_type']) && $filters['user_type'] == 'Admin' && Auth::user()->user_type !== 'Super Admin') {
                return $this->errorResponse("Not Authorized.", 403);
            }

            $users = $this->userRepository->paginate(filters: $filters, perPage: $request->input('per_page', 10));
            return $this->successResponse(new UserCollection($users), "Users retrieved successfully.");
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to fetch users.", $exception->getMessage(), 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if (isset($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            }

            $user = $this->userRepository->create($data);

            return $this->successResponse(new UserResource($user), "User created successfully.", 201);
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to create user.", $exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id): JsonResponse
    {
        try {
            return $this->successResponse(new UserResource($this->userRepository->findById($id)), "User retrieved successfully.");
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to fetch user.", $exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        try {
            $data = $request->validated();
            $user = $this->userRepository->findById($id);

            if (! $user) {
                return $this->errorResponse("Failed to update user.", "User not found", 404);
            }

            if (($user->user_type == 'Super Admin' && Auth::user()->user_type !== 'Super Admin')) {
                return $this->errorResponse("Failed to update user.", 'Unauthorized', 404);
            }

            if (isset($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            }

            $updatedUser = $this->userRepository->update($user->id, $data);

            return $this->successResponse(new UserResource($updatedUser), "User updated successfully.");
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to update user.", $exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $user = $this->userRepository->findById($id);

            if (! $user) {
                return $this->errorResponse("Failed to delete user.", "User not found", 404);
            }

            $this->userRepository->deleteUser($user->id);

            return $this->successResponse(null, "User deleted successfully.");
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to delete user.", $exception->getMessage(), $exception->getCode());
        }
    }

    public function profile(): JsonResponse
    {
        return $this->successResponse(new UserResource(auth()->user()), "User retrieved successfully.");
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = Hash::make($data['password']);
            }

            $updatedUser = $this->userRepository->update($request->user()->id, $data);

            return $this->successResponse(new UserResource($updatedUser), "User profile updated successfully.");
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to update user profile.", $exception->getMessage(), $exception->getCode());
        }
    }

    public function updateUserProfileImage(UpdateProfileImageRequest $request): JsonResponse
    {
        try {
            $image    = $request->file('profile_image');
            $filename = sprintf('%s_%s.%s', time(), uniqid(), $image->getClientOriginalExtension());

            $path = "profiles/{$filename}";
            Storage::disk('public')->put($path, $image->get());

            $this->deleteOldProfileImage();

            $user = $this->userRepository->updateProfileImage(auth()->id(), $path);

            return $this->successResponse(new UserResource($user), "User profile image updated successfully.");
        } catch (\Exception $exception) {
            return $this->errorResponse("Failed to update user profile image.", $exception->getMessage(), $exception->getCode());
        }
    }

    private function deleteOldProfileImage(): void
    {
        $user = auth()->user();

        if ($user && $user->profile_image) {
            Storage::disk('public')->delete($user->profile_image);
        }
    }

    public function userStatus(int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->errorResponse("Failed to update user.", "User not found", 404);
        }

        if ($user->user_type == 'Super Admin' && Auth::user()->user_type !== 'Super Admin') {
            return $this->errorResponse("Failed to update user.", 'Unauthorized', 403);
        }

        $user->status = $user->status === 'Active' ? 'In_Active' : 'Active';
        $user->save();

        return $this->successResponse([
            'id'     => $user->id,
            'status' => $user->status,
        ], 'User status updated successfully.');
    }

    public function restore(int $id): JsonResponse
    {
        try {
            $this->userRepository->restore($id);
            return $this->successResponse(null, 'User restored successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to restore User', $e->getMessage());
        }
    }

}
