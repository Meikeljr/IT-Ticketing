import { Head, router, useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    destroy as destroyCategory,
    store as storeCategory,
    update as updateCategory,
} from '@/routes/admin/categories';
import {
    destroy as destroyDepartment,
    store as storeDepartment,
    update as updateDepartment,
} from '@/routes/admin/departments';
import {
    destroy as destroyItPersonnel,
    store as storeItPersonnel,
    update as updateItPersonnel,
} from '@/routes/admin/it-personnel';
import { index as adminMasterDataIndex } from '@/routes/admin/master-data';
import type { CategoryItem, DepartmentItem, ItPersonnelItem } from '@/types';

type Props = {
    departments: DepartmentItem[];
    categories: CategoryItem[];
    itPersonnel: ItPersonnelItem[];
};

type TabKey = 'categories' | 'departments' | 'personnel';

export default function AdminMasterDataIndex({
    departments,
    categories,
    itPersonnel,
}: Props) {
    const [activeTab, setActiveTab] = useState<TabKey>('categories');

    const tabs: Array<{ key: TabKey; label: string; count: number }> = [
        {
            key: 'categories',
            label: 'Kategori Masalah',
            count: categories.length,
        },
        {
            key: 'departments',
            label: 'Departemen',
            count: departments.length,
        },
        {
            key: 'personnel',
            label: 'Personel IT',
            count: itPersonnel.length,
        },
    ];

    return (
        <>
            <Head title="Master Data" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Master Data"
                    description="Kelola kategori masalah, departemen, dan daftar personel IT internal."
                />

                <div className="flex flex-wrap gap-2 border-b pb-3">
                    {tabs.map((tab) => (
                        <Button
                            key={tab.key}
                            type="button"
                            variant={
                                activeTab === tab.key ? 'default' : 'outline'
                            }
                            size="sm"
                            onClick={() => setActiveTab(tab.key)}
                        >
                            {tab.label} ({tab.count})
                        </Button>
                    ))}
                </div>

                <div
                    key={activeTab}
                    className="animate-in duration-200 fade-in-0 slide-in-from-bottom-1"
                >
                    {activeTab === 'categories' && (
                        <CategoriesSection categories={categories} />
                    )}
                    {activeTab === 'departments' && (
                        <DepartmentsSection departments={departments} />
                    )}
                    {activeTab === 'personnel' && (
                        <PersonnelSection itPersonnel={itPersonnel} />
                    )}
                </div>
            </div>
        </>
    );
}

function CategoriesSection({ categories }: { categories: CategoryItem[] }) {
    const [editing, setEditing] = useState<CategoryItem | null>(null);
    const createForm = useForm({
        name: '',
        description: '',
        is_active: true,
        sla_response_hours: '',
        sla_resolution_hours: '',
    });
    const editForm = useForm({
        name: '',
        description: '',
        is_active: true,
        sla_response_hours: '',
        sla_resolution_hours: '',
    });

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post(storeCategory.url(), {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    };

    const openEdit = (category: CategoryItem) => {
        setEditing(category);
        editForm.setData({
            name: category.name,
            description: category.description ?? '',
            is_active: category.is_active,
            sla_response_hours: category.sla_response_hours?.toString() ?? '',
            sla_resolution_hours:
                category.sla_resolution_hours?.toString() ?? '',
        });
        editForm.clearErrors();
    };

    const submitEdit = (event: FormEvent) => {
        event.preventDefault();
        if (!editing) {
            return;
        }
        editForm.patch(updateCategory.url(editing.id), {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const handleDelete = (category: CategoryItem) => {
        if (!window.confirm(`Hapus kategori "${category.name}"?`)) {
            return;
        }
        router.delete(destroyCategory.url(category.id), {
            preserveScroll: true,
        });
    };

    return (
        <div className="grid gap-6 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>Tambah Kategori</CardTitle>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submitCreate} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="category_name">Nama kategori</Label>
                            <Input
                                id="category_name"
                                required
                                value={createForm.data.name}
                                onChange={(event) =>
                                    createForm.setData(
                                        'name',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={createForm.errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="category_description">
                                Deskripsi (opsional)
                            </Label>
                            <textarea
                                id="category_description"
                                rows={2}
                                value={createForm.data.description}
                                onChange={(event) =>
                                    createForm.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            />
                            <InputError
                                message={createForm.errors.description}
                            />
                        </div>
                        <div className="grid gap-2 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="category_sla_response">
                                    SLA respons (jam)
                                </Label>
                                <Input
                                    id="category_sla_response"
                                    type="number"
                                    min={1}
                                    max={720}
                                    placeholder="Mengikuti prioritas"
                                    value={createForm.data.sla_response_hours}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'sla_response_hours',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        createForm.errors.sla_response_hours
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="category_sla_resolution">
                                    SLA penyelesaian (jam)
                                </Label>
                                <Input
                                    id="category_sla_resolution"
                                    type="number"
                                    min={1}
                                    max={720}
                                    placeholder="Mengikuti prioritas"
                                    value={createForm.data.sla_resolution_hours}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'sla_resolution_hours',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        createForm.errors.sla_resolution_hours
                                    }
                                />
                            </div>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={createForm.data.is_active}
                                onChange={(event) =>
                                    createForm.setData(
                                        'is_active',
                                        event.target.checked,
                                    )
                                }
                                className="size-4 rounded border-input accent-primary"
                            />
                            <span>Aktif untuk tiket baru</span>
                        </label>
                        <Button type="submit" disabled={createForm.processing}>
                            {createForm.processing && <Spinner />}
                            Simpan Kategori
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card className="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Daftar Kategori Masalah</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[520px] text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-3 py-2 font-medium">
                                        Nama
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Tiket
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-3 py-2 text-right font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {categories.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Belum ada kategori.
                                        </td>
                                    </tr>
                                ) : (
                                    categories.map((category) => (
                                        <tr
                                            key={category.id}
                                            className="transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="px-3 py-2.5">
                                                <p className="font-medium">
                                                    {category.name}
                                                </p>
                                                {category.description && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {category.description}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                {category.tickets_count}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <StatusPill
                                                    active={category.is_active}
                                                />
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            openEdit(category)
                                                        }
                                                    >
                                                        Ubah
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="destructive"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleDelete(
                                                                category,
                                                            )
                                                        }
                                                    >
                                                        Hapus
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Ubah Kategori</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="edit_category_name">
                                Nama kategori
                            </Label>
                            <Input
                                id="edit_category_name"
                                required
                                value={editForm.data.name}
                                onChange={(event) =>
                                    editForm.setData('name', event.target.value)
                                }
                            />
                            <InputError message={editForm.errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="edit_category_description">
                                Deskripsi (opsional)
                            </Label>
                            <textarea
                                id="edit_category_description"
                                rows={2}
                                value={editForm.data.description}
                                onChange={(event) =>
                                    editForm.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            />
                            <InputError message={editForm.errors.description} />
                        </div>
                        <div className="grid gap-2 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="edit_category_sla_response">
                                    SLA respons (jam)
                                </Label>
                                <Input
                                    id="edit_category_sla_response"
                                    type="number"
                                    min={1}
                                    max={720}
                                    placeholder="Mengikuti prioritas"
                                    value={editForm.data.sla_response_hours}
                                    onChange={(event) =>
                                        editForm.setData(
                                            'sla_response_hours',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={editForm.errors.sla_response_hours}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="edit_category_sla_resolution">
                                    SLA penyelesaian (jam)
                                </Label>
                                <Input
                                    id="edit_category_sla_resolution"
                                    type="number"
                                    min={1}
                                    max={720}
                                    placeholder="Mengikuti prioritas"
                                    value={editForm.data.sla_resolution_hours}
                                    onChange={(event) =>
                                        editForm.setData(
                                            'sla_resolution_hours',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        editForm.errors.sla_resolution_hours
                                    }
                                />
                            </div>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={editForm.data.is_active}
                                onChange={(event) =>
                                    editForm.setData(
                                        'is_active',
                                        event.target.checked,
                                    )
                                }
                                className="size-4 rounded border-input accent-primary"
                            />
                            <span>Aktif untuk tiket baru</span>
                        </label>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                            >
                                {editForm.processing && <Spinner />}
                                Simpan Perubahan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function DepartmentsSection({
    departments,
}: {
    departments: DepartmentItem[];
}) {
    const [editing, setEditing] = useState<DepartmentItem | null>(null);
    const createForm = useForm({ name: '' });
    const editForm = useForm({ name: '' });

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post(storeDepartment.url(), {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    };

    const openEdit = (department: DepartmentItem) => {
        setEditing(department);
        editForm.setData({ name: department.name });
        editForm.clearErrors();
    };

    const submitEdit = (event: FormEvent) => {
        event.preventDefault();
        if (!editing) {
            return;
        }
        editForm.patch(updateDepartment.url(editing.id), {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const handleDelete = (department: DepartmentItem) => {
        if (!window.confirm(`Hapus departemen "${department.name}"?`)) {
            return;
        }
        router.delete(destroyDepartment.url(department.id), {
            preserveScroll: true,
        });
    };

    return (
        <div className="grid gap-6 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>Tambah Departemen</CardTitle>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submitCreate} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="department_name">
                                Nama departemen
                            </Label>
                            <Input
                                id="department_name"
                                required
                                value={createForm.data.name}
                                onChange={(event) =>
                                    createForm.setData(
                                        'name',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={createForm.errors.name} />
                        </div>
                        <Button type="submit" disabled={createForm.processing}>
                            {createForm.processing && <Spinner />}
                            Simpan Departemen
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card className="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Daftar Departemen</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[420px] text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-3 py-2 font-medium">
                                        Nama
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        User
                                    </th>
                                    <th className="px-3 py-2 text-right font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {departments.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Belum ada departemen.
                                        </td>
                                    </tr>
                                ) : (
                                    departments.map((department) => (
                                        <tr
                                            key={department.id}
                                            className="transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="px-3 py-2.5 font-medium">
                                                {department.name}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                {department.users_count}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            openEdit(department)
                                                        }
                                                    >
                                                        Ubah
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="destructive"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleDelete(
                                                                department,
                                                            )
                                                        }
                                                    >
                                                        Hapus
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Ubah Departemen</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="edit_department_name">
                                Nama departemen
                            </Label>
                            <Input
                                id="edit_department_name"
                                required
                                value={editForm.data.name}
                                onChange={(event) =>
                                    editForm.setData('name', event.target.value)
                                }
                            />
                            <InputError message={editForm.errors.name} />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                            >
                                {editForm.processing && <Spinner />}
                                Simpan Perubahan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function PersonnelSection({ itPersonnel }: { itPersonnel: ItPersonnelItem[] }) {
    const [editing, setEditing] = useState<ItPersonnelItem | null>(null);
    const createForm = useForm({ name: '', is_active: true });
    const editForm = useForm({ name: '', is_active: true });

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post(storeItPersonnel.url(), {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    };

    const openEdit = (person: ItPersonnelItem) => {
        setEditing(person);
        editForm.setData({
            name: person.name,
            is_active: person.is_active,
        });
        editForm.clearErrors();
    };

    const submitEdit = (event: FormEvent) => {
        event.preventDefault();
        if (!editing) {
            return;
        }
        editForm.patch(updateItPersonnel.url(editing.id), {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const handleDelete = (person: ItPersonnelItem) => {
        if (!window.confirm(`Hapus personel IT "${person.name}"?`)) {
            return;
        }
        router.delete(destroyItPersonnel.url(person.id), {
            preserveScroll: true,
        });
    };

    return (
        <div className="grid gap-6 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>Tambah Personel IT</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <p className="text-xs text-muted-foreground">
                        Data personel IT digunakan untuk mencatat aktivitas dan
                        personel yang menyelesaikan tiket (bukan akun login
                        aplikasi).
                    </p>
                    <form onSubmit={submitCreate} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="personnel_name">
                                Nama personel
                            </Label>
                            <Input
                                id="personnel_name"
                                required
                                value={createForm.data.name}
                                onChange={(event) =>
                                    createForm.setData(
                                        'name',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={createForm.errors.name} />
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={createForm.data.is_active}
                                onChange={(event) =>
                                    createForm.setData(
                                        'is_active',
                                        event.target.checked,
                                    )
                                }
                                className="size-4 rounded border-input accent-primary"
                            />
                            <span>Aktif untuk penyelesaian tiket</span>
                        </label>
                        <Button type="submit" disabled={createForm.processing}>
                            {createForm.processing && <Spinner />}
                            Simpan Personel
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card className="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Daftar Personel IT</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[500px] text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-3 py-2 font-medium">
                                        Nama
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Penyelesaian
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-3 py-2 text-right font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {itPersonnel.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-3 py-6 text-center text-muted-foreground"
                                        >
                                            Belum ada personel IT.
                                        </td>
                                    </tr>
                                ) : (
                                    itPersonnel.map((person) => (
                                        <tr
                                            key={person.id}
                                            className="transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="px-3 py-2.5 font-medium">
                                                {person.name}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                {person.resolutions_count}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <StatusPill
                                                    active={person.is_active}
                                                />
                                            </td>
                                            <td className="px-3 py-2.5">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            openEdit(person)
                                                        }
                                                    >
                                                        Ubah
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="destructive"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleDelete(person)
                                                        }
                                                    >
                                                        Hapus
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Ubah Personel IT</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="edit_personnel_name">
                                Nama personel
                            </Label>
                            <Input
                                id="edit_personnel_name"
                                required
                                value={editForm.data.name}
                                onChange={(event) =>
                                    editForm.setData('name', event.target.value)
                                }
                            />
                            <InputError message={editForm.errors.name} />
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={editForm.data.is_active}
                                onChange={(event) =>
                                    editForm.setData(
                                        'is_active',
                                        event.target.checked,
                                    )
                                }
                                className="size-4 rounded border-input accent-primary"
                            />
                            <span>Aktif untuk penyelesaian tiket</span>
                        </label>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                            >
                                {editForm.processing && <Spinner />}
                                Simpan Perubahan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function StatusPill({ active }: { active: boolean }) {
    return (
        <span
            className={
                active
                    ? 'rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
                    : 'rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground'
            }
        >
            {active ? 'Aktif' : 'Nonaktif'}
        </span>
    );
}

AdminMasterDataIndex.layout = {
    breadcrumbs: [
        {
            title: 'Master Data',
            href: adminMasterDataIndex(),
        },
    ],
};
