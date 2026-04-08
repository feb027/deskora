import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Confirm Password" />

            <div className="mb-5">
                <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">Security Check</p>
                <h1 className="mt-2 text-2xl font-semibold text-[var(--color-text)]">Konfirmasi password</h1>
                <p className="mt-2 text-sm leading-6 text-[var(--color-text-muted)]">
                    Area ini butuh verifikasi tambahan. Masukkan password Anda sebelum melanjutkan.
                </p>
            </div>

            <form onSubmit={submit} className="space-y-5">
                <div>
                    <InputLabel htmlFor="password" value="Password" className="text-[var(--color-text)]" />

                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-2 block w-full rounded-2xl border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]/30"
                        isFocused={true}
                        onChange={(e) => setData('password', e.target.value)}
                    />

                    <InputError message={errors.password} className="mt-2 text-[var(--color-danger)]" />
                </div>

                <div className="flex items-center justify-end">
                    <PrimaryButton
                        className="rounded-2xl border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold normal-case tracking-normal text-white hover:opacity-90 focus:ring-[var(--color-accent)]/40"
                        disabled={processing}
                    >
                        Confirm
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
