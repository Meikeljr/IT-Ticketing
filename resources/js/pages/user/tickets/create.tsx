import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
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
    initialCategoryId: number | null;
    initialDescription: string | null;
    priorities: TicketChoice[];
};

const selectClassName =
    'h-11 w-full rounded-xl border border-input bg-background px-3 text-sm shadow-xs outline-none transition-[border-color,box-shadow] duration-200 hover:border-ring/50 focus-visible:border-ring focus-visible:ring-4 focus-visible:ring-ring/15';

const textareaClassName =
    'flex w-full rounded-xl border border-input bg-background px-3 py-2.5 text-sm shadow-xs outline-none transition-[border-color,box-shadow] duration-200 hover:border-ring/50 focus-visible:border-ring focus-visible:ring-4 focus-visible:ring-ring/15';

export default function UserTicketCreate({
    categories,
    departments,
    defaultDepartmentId,
    initialCategoryId,
    initialDescription,
    priorities,
}: Props) {
    return (
        <>
            <Head title="Buat Tiket" />

            <div className="flex flex-1 flex-col gap-5">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-[-0.02em] text-ink">
                            Buat Tiket
                        </h1>
                        <p className="mt-0.5 max-w-xl text-sm text-body">
                            Jelaskan kendala IT yang Anda alami. Tim IT akan
                            menindaklanjuti laporan Anda.
                        </p>
                    </div>
                    <Link
                        href={ticketsIndex()}
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        Kembali ke tiket saya
                    </Link>
                </div>

                <Form
                    {...store.form()}
                    className="glass-panel w-full max-w-3xl space-y-5 p-5 md:p-7"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="department_id">
                                        Departemen
                                    </Label>
                                    <select
                                        id="department_id"
                                        name="department_id"
                                        required
                                        defaultValue={defaultDepartmentId ?? ''}
                                        className={selectClassName}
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

                                <div className="grid gap-1.5">
                                    <Label htmlFor="location_text">
                                        Lokasi (opsional)
                                    </Label>
                                    <Input
                                        id="location_text"
                                        name="location_text"
                                        maxLength={100}
                                        className="h-11 rounded-xl"
                                        placeholder="Contoh: Pos 1, Fasgal, Area Tongkang"
                                    />
                                    <InputError
                                        message={errors.location_text}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="category_id">
                                        Kategori masalah
                                    </Label>
                                    <select
                                        id="category_id"
                                        name="category_id"
                                        required
                                        defaultValue={initialCategoryId ?? ''}
                                        className={selectClassName}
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

                                <div className="grid gap-1.5">
                                    <Label htmlFor="priority">
                                        Prioritas masalah
                                    </Label>
                                    <select
                                        id="priority"
                                        name="priority"
                                        defaultValue=""
                                        className={selectClassName}
                                    >
                                        <option value="">
                                            Belum ditentukan
                                        </option>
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
                            </div>

                            <p className="-mt-2 text-xs text-meta">
                                Pilih prioritas sesuai dampak kendala. Admin
                                tetap dapat menyesuaikannya setelah tiket
                                diperiksa.
                            </p>

                            <div className="grid gap-1.5">
                                <Label htmlFor="description">
                                    Deskripsi masalah
                                </Label>
                                <textarea
                                    id="description"
                                    name="description"
                                    required
                                    maxLength={5000}
                                    rows={6}
                                    defaultValue={initialDescription ?? ''}
                                    placeholder="Jelaskan kronologi, pesan error, dan dampak kendala."
                                    className={textareaClassName}
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="asset_information">
                                    Informasi perangkat/aset (opsional)
                                </Label>
                                <textarea
                                    id="asset_information"
                                    name="asset_information"
                                    maxLength={2000}
                                    rows={3}
                                    placeholder="Contoh: Laptop inventaris IT-001, Windows 11."
                                    className={textareaClassName}
                                />
                                <InputError
                                    message={errors.asset_information}
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="attachments">
                                    Lampiran (opsional)
                                </Label>
                                <input
                                    id="attachments"
                                    name="attachments[]"
                                    type="file"
                                    multiple
                                    className="w-full rounded-xl border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none file:mr-3 file:rounded-lg file:border-0 file:bg-muted file:px-3 file:py-1 file:text-sm focus-visible:border-ring focus-visible:ring-4 focus-visible:ring-ring/15"
                                />
                                <p className="text-xs text-meta">
                                    Maksimal 5 berkas, masing-masing 5 MB.
                                    Format: JPG, PNG, PDF, DOC/DOCX, XLS/XLSX,
                                    TXT, atau ZIP.
                                </p>
                                <InputError message={errors.attachments} />
                                <InputError message={errors['attachments.0']} />
                            </div>

                            <div className="flex flex-wrap items-center gap-3 border-t border-border/70 pt-4">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="brand-gradient rounded-xl text-white shadow-sm"
                                >
                                    {processing && <Spinner />}
                                    Kirim Tiket
                                </Button>
                                <Button
                                    variant="outline"
                                    asChild
                                    className="rounded-xl"
                                >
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
