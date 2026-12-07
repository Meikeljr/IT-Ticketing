import { Head, Link, router, useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    index as adminUsersIndex,
    store as adminUsersStore,
    toggleActive as adminUsersToggleActive,
    update as adminUsersUpdate,
} from '@/routes/admin/users';
import type { ManagedUser, Paginated, TicketOption } from '@/types';

type Props = {
    users: Paginated<ManagedUser>;
    filters: {
        search: string | null;
        status: string | null;
        department_id: string | null;
    };
    departments: TicketOption[];
};

export default function AdminUsersIndex({ users, filters, departments }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [departmentId, setDepartmentId] = useState(
        filters.department_id ?? '',
    );
    const [createOpen, setCreateOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<ManagedUser | null>(null);

    const createForm = useForm({
        name: '',
        email: '',
        password: '',
        department_id: '',
        is_active: true,
    });

    const editForm = useForm({
        name: '',
        email: '',
        password: '',
        department_id: '',
        is_active: true,
    });

    const submitFilters = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            adminUsersIndex.url(),
            {
                search: search || undefined,
                status: status || undefined,
                department_id: departmentId || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setDepartmentId('');

        router.get(
            adminUsersIndex.url(),
            {},
            { preserveState: true, replace: true },
        );
    };

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();

        createForm.post(adminUsersStore.url(), {
            preserveScroll: true,
            onSuccess: () => {
                createForm.reset();
                setCreateOpen(false);
            },
        });
    };

    const openEdit = (user: ManagedUser) => {
        setEditingUser(user);
        editForm.setData({
            name: user.name,
            email: user.email,
            password: '',
            department_id: user.department_id ? String(user.department_id) : '',
            is_active: user.is_active,
        });
        editForm.clearErrors();
    };

    const submitEdit = (event: FormEvent) => {
        event.preventDefault();

        if (!editingUser) {
            return;
        }

        editForm.patch(adminUsersUpdate.url(editingUser.id), {
            preserveScroll: true,
            onSuccess: () => {
                setEditingUser(null);
                editForm.reset('password');
            },
        });
    };

    const handleToggleActive = (user: ManagedUser) => {
        const action = user.is_active ? 'nonaktifkan' : 'aktifkan';
        if (!window.confirm(`Apakah Anda yakin ingin me-${action} akun ${user.name}?`)) {
            return;
        }

        router.patch(
            adminUsersToggleActive.url(user.id),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Kelola User" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Kelola Akun User"
                        description="Tambah, ubah, aktifkan, atau nonaktifkan akun karyawan pelapor."
                    />
                    <Button onClick={() => setCreateOpen(true)}>
                        Tambah User
                    </Button>
                </div>

                <form
                    onSubmit={submitFilters}
                    className="grid gap-3 rounded-xl border bg-card p-4 text-card-foreground sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div className="flex flex-col gap-1">
                        <label htmlFor="search" className="text-sm font-medium">
                            Cari nama atau email
                        </label>
                        <Input
                            id="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Nama atau email"
                        />
                    </div>

                    <div className="flex flex-col gap-1">
                        <label htmlFor="status" className="text-sm font-medium">
                            Status akun
                        </label>
                        <select
                            id="status"
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>

                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor="department_id"
                            className="text-sm font-medium"
                        >
                            Departemen
                        </label>
                        <select
                            id="department_id"
                            value={departmentId}
                            onChange={(event) =>
                                setDepartmentId(event.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Semua departemen</option>
                            {departments.map((department) => (
                                <option
                                    key={department.id}
                                    value={department.id}
                                >
                                    {department.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-wrap items-end gap-2">
                        <Button type="submit">Terapkan</Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={resetFilters}
                        >
                            Reset
                        </Button>
                    </div>
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full min-w-[760px] text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nama</th>
                                <th className="px-4 py-3 font-medium">Email</th>
                                <th className="px-4 py-3 font-medium">
                                    Departemen
                                </th>
                                <th className="px-4 py-3 font-medium">Tiket</th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {users.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        Belum ada akun user yang sesuai.
                                    </td>
                                </tr>
                            ) : (
                                users.data.map((user) => (
                                    <tr key={user.id}>
                                        <td className="px-4 py-3 font-medium">
                                            {user.name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {user.email}
                                        </td>
                                        <td className="px-4 py-3">
                                            {user.department ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {user.tickets_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <ActiveBadge
                                                active={user.is_active}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        openEdit(user)
                                                    }
                                                >
                                                    Ubah
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant={
                                                        user.is_active
                                                            ? 'destructive'
                                                            : 'secondary'
                                                    }
                                                    size="sm"
                                                    onClick={() =>
                                                        handleToggleActive(user)
                                                    }
                                                >
                                                    {user.is_active
                                                        ? 'Nonaktifkan'
                                                        : 'Aktifkan'}
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {users.last_page > 1 && (
                    <nav
                        className="flex flex-wrap items-center gap-1"
                        aria-label="Pagination"
                    >
                        {users.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded-md border px-3 py-1 text-sm ${
                                        link.active
                                            ? 'bg-primary text-primary-foreground'
                                            : ''
                                    }`}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <span
                                    key={index}
                                    className="rounded-md border px-3 py-1 text-sm text-muted-foreground opacity-50"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ),
                        )}
                    </nav>
                )}
            </div>

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Akun User</DialogTitle>
                        <DialogDescription>
                            Buat akun login baru untuk karyawan (role User).
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitCreate} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="create_name">Nama lengkap</Label>
                            <Input
                                id="create_name"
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
                            <Label htmlFor="create_email">Email</Label>
                            <Input
                                id="create_email"
                                type="email"
                                required
                                value={createForm.data.email}
                                onChange={(event) =>
                                    createForm.setData(
                                        'email',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={createForm.errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="create_password">Password</Label>
                            <Input
                                id="create_password"
                                type="password"
                                required
                                value={createForm.data.password}
                                onChange={(event) =>
                                    createForm.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={createForm.errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="create_department_id">
                                Departemen
                            </Label>
                            <select
                                id="create_department_id"
                                required
                                value={createForm.data.department_id}
                                onChange={(event) =>
                                    createForm.setData(
                                        'department_id',
                                        event.target.value,
                                    )
                                }
                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                            >
                                <option value="" disabled>
                                    Pilih departemen
                                </option>
                                {departments.map((department) => (
                                    <option
                                        key={department.id}
                                        value={department.id}
                                    >
                                        {department.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={createForm.errors.department_id}
                            />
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
                            <span>Akun aktif</span>
                        </label>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                {createForm.processing && <Spinner />}
                                Simpan User
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={editingUser !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setEditingUser(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Ubah Akun User</DialogTitle>
                        <DialogDescription>
                            Kosongkan password jika tidak ingin mengganti
                            password user.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="edit_name">Nama lengkap</Label>
                            <Input
                                id="edit_name"
                                required
                                value={editForm.data.name}
                                onChange={(event) =>
                                    editForm.setData('name', event.target.value)
                                }
                            />
                            <InputError message={editForm.errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="edit_email">Email</Label>
                            <Input
                                id="edit_email"
                                type="email"
                                required
                                value={editForm.data.email}
                                onChange={(event) =>
                                    editForm.setData(
                                        'email',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={editForm.errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="edit_password">
                                Password baru (opsional)
                            </Label>
                            <Input
                                id="edit_password"
                                type="password"
                                value={editForm.data.password}
                                onChange={(event) =>
                                    editForm.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={editForm.errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="edit_department_id">
                                Departemen
                            </Label>
                            <select
                                id="edit_department_id"
                                required
                                value={editForm.data.department_id}
                                onChange={(event) =>
                                    editForm.setData(
                                        'department_id',
                                        event.target.value,
                                    )
                                }
                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                            >
                                <option value="" disabled>
                                    Pilih departemen
                                </option>
                                {departments.map((department) => (
                                    <option
                                        key={department.id}
                                        value={department.id}
                                    >
                                        {department.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={editForm.errors.department_id}
                            />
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
                            <span>Akun aktif</span>
                        </label>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditingUser(null)}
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
        </>
    );
}

function ActiveBadge({ active }: { active: boolean }) {
    return (
        <span
            className={
                active
                    ? 'rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
                    : 'rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800 dark:bg-rose-950 dark:text-rose-200'
            }
        >
            {active ? 'Aktif' : 'Nonaktif'}
        </span>
    );
}

AdminUsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Kelola User',
            href: adminUsersIndex(),
        },
    ],
};
