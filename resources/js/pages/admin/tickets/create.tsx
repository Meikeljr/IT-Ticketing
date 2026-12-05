import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    index as adminTicketsIndex,
    store as adminTicketStore,
} from '@/routes/admin/tickets';
import type { TicketChoice, TicketOption } from '@/types';

type ReporterOption = {
    id: number;
    name: string;
    email: string;
};

type Props = {
    categories: TicketOption[];
    locations: TicketOption[];
    users: ReporterOption[];
    priorities: TicketChoice[];
};

export default function AdminTicketCreate({
    categories,
    locations,
    users,
    priorities,
}: Props) {
    return (
        <>
            <Head title="Buat Tiket" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Buat Tiket"
                        description="Catat laporan yang disampaikan langsung ke tim IT atas nama user terkait."
                    />
                    <Link
                        href={adminTicketsIndex()}
                        className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Kembali ke semua tiket
                    </Link>
                </div>

                <Form
                    {...adminTicketStore.form()}
                    className="max-w-2xl space-y-6 rounded-xl border bg-card p-6 text-card-foreground shadow-sm"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="user_id">
                                    Pemilik tiket (user yang melapor)
                                </Label>
                                <select
                                    id="user_id"
                                    name="user_id"
                                    required
                                    defaultValue=""
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                >
                                    <option value="" disabled>
                                        Pilih user
                                    </option>
                                    {users.map((user) => (
                                        <option key={user.id} value={user.id}>
                                            {user.name} — {user.email}
                                        </option>
                                    ))}
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    Tiket akan muncul di halaman "Tiket Saya"
                                    milik user tersebut.
                                </p>
                                <InputError message={errors.user_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="category_id">
                                    Kategori masalah
                                </Label>
                                <select
                                    id="category_id"
                                    name="category_id"
                                    required
                                    defaultValue=""
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                >
                                    <option value="" disabled>
                                        Pilih kategori
                                    </option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.category_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="priority">
                                    Prioritas (opsional)
                                </Label>
                                <select
                                    id="priority"
                                    name="priority"
                                    defaultValue=""
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                >
                                    <option value="">Belum ditentukan</option>
                                    {priorities.map((priority) => (
                                        <option
                                            key={priority.value}
                                            value={priority.value}
                                        >
                                            {priority.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.priority} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="location_id">
                                    Lokasi/unit kerja
                                </Label>
                                <select
                                    id="location_id"
                                    name="location_id"
                                    defaultValue=""
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                >
                                    <option value="">Tidak ditentukan</option>
                                    {locations.map((location) => (
                                        <option
                                            key={location.id}
                                            value={location.id}
                                        >
                                            {location.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.location_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    Deskripsi masalah
                                </Label>
                                <textarea
                                    id="description"
                                    name="description"
                                    required
                                    maxLength={5000}
                                    rows={5}
                                    placeholder="Jelaskan kronologi, pesan error, dan dampak kendala yang disampaikan user."
                                    className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Judul tiket dibuat otomatis dari deskripsi.
                                </p>
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="asset_information">
                                    Informasi perangkat/aset (opsional)
                                </Label>
                                <textarea
                                    id="asset_information"
                                    name="asset_information"
                                    maxLength={2000}
                                    rows={3}
                                    placeholder="Contoh: Laptop inventaris IT-001, Windows 11."
                                    className="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                />
                                <InputError
                                    message={errors.asset_information}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="attachments">
                                    Lampiran (opsional)
                                </Label>
                                <input
                                    id="attachments"
                                    name="attachments[]"
                                    type="file"
                                    multiple
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1 file:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Maksimal 5 berkas, masing-masing 5 MB. Format:
                                    JPG, PNG, PDF, DOC/DOCX, XLS/XLSX, TXT, atau
                                    ZIP.
                                </p>
                                <InputError message={errors.attachments} />
                                <InputError message={errors['attachments.0']} />
                            </div>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Simpan Tiket
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={adminTicketsIndex()}>Batal</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AdminTicketCreate.layout = {
    breadcrumbs: [
        {
            title: 'Semua Tiket',
            href: adminTicketsIndex(),
        },
        {
            title: 'Buat Tiket',
            href: '',
        },
    ],
};
