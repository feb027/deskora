import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.email'));
    };

    return (
        <GuestLayout>
            <Head title="Forgot Password" />

            <div className="mb-5">
                <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">Recovery</p>
                <h1 className="mt-2 text-2xl font-semibold text-[var(--color-text)]">Reset password</h1>
                <p className="mt-2 text-sm leading-6 text-[var(--color-text-muted)]">
                    Masukkan email akun Anda. Kami akan kirim link untuk membuat password baru.
                </p>
            </div>

            {status && (
                <div className="mb-4 rounded-2xl border border-[var(--color-success)] bg-[var(--color-success-soft)] px-4 py-3 text-sm font-medium text-[var(--color-success)]">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <TextInput
                    id="email"
                    type="email"
                    name="email"
                    value={data.email}
                    className="mt-2 block w-full rounded-2xl border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]/30"
                    isFocused={true}
                    onChange={(e) => setData('email', e.target.value)}
                />

                <InputError message={errors.email} className="mt-2 text-[var(--color-danger)]" />

                <div className="flex items-center justify-end">
                    <PrimaryButton
                        className="rounded-2xl border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold normal-case tracking-normal text-white hover:opacity-90 focus:ring-[var(--color-accent)]/40"
                        disabled={processing}
                    >
                        Kirim Link Reset
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
