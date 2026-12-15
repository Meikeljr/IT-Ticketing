import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index as ticketsIndex, store } from '@/routes/tickets';
import type { TicketChoice, TicketOption } from '@/types';

type Props = {
    categories: TicketOption[];
    departments: TicketOption[];
    defaultDepartmentId: number | null;
    priorities: TicketChoice[];
};

export default function UserTicketCreate({
    categories,
    departments,
    defaultDepartmentId,
    priorities,
}: Props) {
    return (
        <>
            <Head title="Buat Tiket" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <Heading
                        title="Buat Tiket"
                        description="Jelaskan kendala IT yang Anda alami. Tim IT akan menindaklanjuti laporan Anda."
                    />
                    <Link
                        href={ticketsIndex()}
                        className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Kembali ke tiket saya
                    </Link>
                </div>

                <Form
                    {...store.form()}
                    className="max-w-2xl space-y-6 rounded-xl border bg-card p-6 text-card-foreground shadow-sm"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="department_id">
                                        Departemen
                                    </Label>
                                    <select
                                        id="department_id"
                                        name="department_id"
                                        required
                                        defaultValue={
                                            defaultDepartmentId ?? ''
                                        }
                                        className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                                        message={errors.department_id}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="location_text">
                                        Lokasi (opsional)
                                    </Label>
                                    <Input
                                        id="location_text"
                                        name="location_text"
                                        maxLength={100}
                                        placeholder="Contoh: Pos 1, Fasgal, Area Tongkang"
                                    />
                                    <InputError
                                        message={errors.location_text}
                                    />
                                </div>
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
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                                    Prioritas masalah
                                </Label>
                                <select
                                    id="priority"
                                    name="priority"
                                    defaultValue=""
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs transition-[border-color,box-shadow] duration-200 outline-none hover:border-ring/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                                <p className="text-xs text-muted-foreground">
                                    Pilih sesuai dampak kendala. Admin tetap
                                    dapat menyesuaikan prioritas setelah tiket
                                    diperiksa.
                                </p>
                                <InputError message={errors.priority} />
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
                                    placeholder="Jelaskan kronologi, pesan error, dan dampak kendala."
                                    className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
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
                                    className="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1 file:text-sm focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Maksimal 5 berkas, masing-masing 5 MB.
                                    Format: JPG, PNG, PDF, DOC/DOCX, XLS/XLSX,
                                    TXT, atau ZIP.
                                </p>
                                <InputError message={errors.attachments} />
                                <InputError message={errors['attachments.0']} />
                            </div>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Kirim Tiket
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={ticketsIndex()}>Batal</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

UserTicketCreate.layout = {
    breadcrumbs: [
        {
            title: 'Tiket Saya',
            href: ticketsIndex(),
        },
        {
            title: 'Buat Tiket',
            href: '/tickets/create',
        },
    ],
};
