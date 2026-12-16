import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { accept } from '@/routes/invitation';

type Props = {
    userId: number;
    token: string;
    name: string;
    email: string;
    passwordRules: string;
};

export default function AcceptInvitation({
    userId,
    token,
    name,
    email,
    passwordRules,
}: Props) {
    return (
        <>
            <Head title="Aktivasi akun" />

            <Form
                {...accept.form({ user: userId, token })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <p className="text-sm text-muted-foreground">
                            Halo {name}, buat password untuk mengaktifkan akun{' '}
                            <span className="font-medium text-foreground">
                                {email}
                            </span>
                            .
                        </p>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                value={email}
                                readOnly
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                placeholder="Password"
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Konfirmasi password
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                placeholder="Konfirmasi password"
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <Button
                            type="submit"
                            className="brand-gradient mt-2 w-full rounded-xl text-white"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Simpan password
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

AcceptInvitation.layout = {
    title: 'Aktivasi akun',
    description: 'Buat password untuk mengaktifkan akun Anda',
};
