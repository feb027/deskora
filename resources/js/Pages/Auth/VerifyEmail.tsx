import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function VerifyEmail({ status }: { status?: string }) {
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    return (
        <GuestLayout>
            <Head title="Email Verification" />

            <div className="mb-5">
                <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">Verifikasi</p>
                <h1 className="mt-2 text-2xl font-semibold text-[var(--color-text)]">Verifikasi email</h1>
                <p className="mt-2 text-sm leading-6 text-[var(--color-text-muted)]">
                    Sebelum mulai, verifikasi dulu email Anda dari link yang sudah dikirim. Jika belum menerima,
                    Anda bisa kirim ulang dari halaman ini.
                </p>
            </div>

            {status === 'verification-link-sent' && (
                <div className="mb-4 rounded-2xl border border-[var(--color-success)] bg-[var(--color-success-soft)] px-4 py-3 text-sm font-medium text-[var(--color-success)]">
                    Link verifikasi baru sudah dikirim ke email yang Anda daftarkan.
                </div>
            )}

            <form onSubmit={submit}>
                <div className="mt-4 flex items-center justify-between gap-4">
                    <PrimaryButton
                        className="rounded-2xl border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold normal-case tracking-normal text-white hover:opacity-90 focus:ring-[var(--color-accent)]/40"
                        disabled={processing}
                    >
                        Kirim Ulang Email Verifikasi
                    </PrimaryButton>

                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="rounded-md text-sm text-[var(--color-text-muted)] underline underline-offset-4 hover:text-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent)]/50"
                    >
                        Log Out
                    </Link>
                </div>
            </form>
        </GuestLayout>
    );
}
