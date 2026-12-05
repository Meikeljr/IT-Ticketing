<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCategoryRequest;
use App\Http\Requests\SaveDepartmentRequest;
use App\Http\Requests\SaveItPersonnelRequest;
use App\Http\Requests\SaveLocationRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItPersonnel;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    /**
     * Display master data lists for Admin management.
     */
    public function index(): Response
    {
        return Inertia::render('admin/master-data/index', [
            'departments' => Department::query()
                ->withCount('users')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Department $department): array => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'users_count' => $department->users_count,
                ])
                ->all(),
            'locations' => Location::query()
                ->withCount('tickets')
                ->orderBy('name')
                ->get(['id', 'name', 'description'])
                ->map(fn (Location $location): array => [
                    'id' => $location->id,
                    'name' => $location->name,
                    'description' => $location->description,
                    'tickets_count' => $location->tickets_count,
                ])
                ->all(),
            'categories' => Category::query()
                ->withCount('tickets')
                ->orderBy('name')
                ->get(['id', 'name', 'description', 'is_active', 'sla_response_hours', 'sla_resolution_hours'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'is_active' => $category->is_active,
                    'sla_response_hours' => $category->sla_response_hours,
                    'sla_resolution_hours' => $category->sla_resolution_hours,
                    'tickets_count' => $category->tickets_count,
                ])
                ->all(),
            'itPersonnel' => ItPersonnel::query()
                ->withCount(['assignments', 'resolutions'])
                ->orderBy('name')
                ->get(['id', 'name', 'is_active'])
                ->map(fn (ItPersonnel $person): array => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'is_active' => $person->is_active,
                    'assignments_count' => $person->assignments_count,
                    'resolutions_count' => $person->resolutions_count,
                ])
                ->all(),
        ]);
    }

    public function storeDepartment(SaveDepartmentRequest $request): RedirectResponse
    {
        Department::query()->create([
            'name' => $request->string('name')->trim()->value(),
        ]);

        return $this->redirectWithToast(__('Departemen ditambahkan.'));
    }

    public function updateDepartment(SaveDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update([
            'name' => $request->string('name')->trim()->value(),
        ]);

        return $this->redirectWithToast(__('Departemen diperbarui.'));
    }

    public function destroyDepartment(Department $department): RedirectResponse
    {
        $department->delete();

        return $this->redirectWithToast(__('Departemen dihapus.'));
    }

    public function storeLocation(SaveLocationRequest $request): RedirectResponse
    {
        Location::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->filled('description')
                ? $request->string('description')->trim()->value()
                : null,
        ]);

        return $this->redirectWithToast(__('Lokasi ditambahkan.'));
    }

    public function updateLocation(SaveLocationRequest $request, Location $location): RedirectResponse
    {
        $location->update([
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->filled('description')
                ? $request->string('description')->trim()->value()
                : null,
        ]);

        return $this->redirectWithToast(__('Lokasi diperbarui.'));
    }

    public function destroyLocation(Location $location): RedirectResponse
    {
        $location->delete();

        return $this->redirectWithToast(__('Lokasi dihapus.'));
    }

    public function storeCategory(SaveCategoryRequest $request): RedirectResponse
    {
        Category::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->filled('description')
                ? $request->string('description')->trim()->value()
                : null,
            'is_active' => $request->boolean('is_active', true),
            'sla_response_hours' => $request->filled('sla_response_hours')
                ? $request->integer('sla_response_hours')
                : null,
            'sla_resolution_hours' => $request->filled('sla_resolution_hours')
                ? $request->integer('sla_resolution_hours')
                : null,
        ]);

        return $this->redirectWithToast(__('Kategori ditambahkan.'));
    }

    public function updateCategory(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update([
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->filled('description')
                ? $request->string('description')->trim()->value()
                : null,
            'is_active' => $request->boolean('is_active', $category->is_active),
            'sla_response_hours' => $request->filled('sla_response_hours')
                ? $request->integer('sla_response_hours')
                : null,
            'sla_resolution_hours' => $request->filled('sla_resolution_hours')
                ? $request->integer('sla_resolution_hours')
                : null,
        ]);

        return $this->redirectWithToast(__('Kategori diperbarui.'));
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->tickets()->exists()) {
            return $this->redirectWithToast(
                __('Kategori sudah digunakan pada tiket. Nonaktifkan kategori sebagai gantinya.'),
                'error',
            );
        }

        $category->delete();

        return $this->redirectWithToast(__('Kategori dihapus.'));
    }

    public function storeItPersonnel(SaveItPersonnelRequest $request): RedirectResponse
    {
        ItPersonnel::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->redirectWithToast(__('Personel IT ditambahkan.'));
    }

    public function updateItPersonnel(SaveItPersonnelRequest $request, ItPersonnel $itPersonnel): RedirectResponse
    {
        $itPersonnel->update([
            'name' => $request->string('name')->trim()->value(),
            'is_active' => $request->boolean('is_active', $itPersonnel->is_active),
        ]);

        return $this->redirectWithToast(__('Personel IT diperbarui.'));
    }

    public function destroyItPersonnel(ItPersonnel $itPersonnel): RedirectResponse
    {
        if ($itPersonnel->assignments()->exists() || $itPersonnel->resolutions()->exists()) {
            return $this->redirectWithToast(
                __('Personel IT memiliki riwayat penugasan atau penyelesaian. Nonaktifkan personel sebagai gantinya.'),
                'error',
            );
        }

        $itPersonnel->delete();

        return $this->redirectWithToast(__('Personel IT dihapus.'));
    }

    private function redirectWithToast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('admin.master-data.index');
    }
}
