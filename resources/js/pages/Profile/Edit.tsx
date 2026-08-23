import { FormEventHandler } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { AppLayout } from '../../layouts/AppLayout';

interface AuthProps {
    auth: {
        user: { id: number; name: string; email: string; email_verified_at?: string | null } | null;
        [key: string]: unknown;
    };
    [key: string]: unknown;
}

export default function Edit({ mustVerifyEmail, status }: { mustVerifyEmail: boolean; status?: string }) {
    const { auth } = usePage<AuthProps>().props;
    const user = auth.user;

    const {
        data,
        setData,
        patch,
        errors,
        processing,
        recentlySuccessful,
    } = useForm({
        name: user?.name || '',
        email: user?.email || '',
    });

    const submitProfileInfo: FormEventHandler = (e) => {
        e.preventDefault();
        patch('/profile');
    };

    const {
        data: passwordData,
        setData: setPasswordData,
        patch: updatePassword,
        errors: passwordErrors,
        processing: passwordProcessing,
        recentlySuccessful: passwordRecentlySuccessful,
        reset: resetPasswordForm,
    } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submitPassword: FormEventHandler = (e) => {
        e.preventDefault();
        updatePassword('/profile/password', {
            preserveScroll: true,
            onSuccess: () => resetPasswordForm(),
        });
    };

    return (
        <AppLayout>
            <Head title="Meu Perfil" />

            <div className="max-w-7xl mx-auto space-y-6">
                {/* Profile Information Block */}
                <div className="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4 sm:p-8">
                    <section className="max-w-xl">
                        <header>
                            <h2 className="text-lg font-medium text-gray-900 dark:text-gray-100">Informações do Perfil</h2>
                            <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                Atualize as informações do seu perfil e o endereço de e-mail.
                            </p>
                        </header>

                        <form onSubmit={submitProfileInfo} className="mt-6 space-y-6">
                            <div>
                                <label htmlFor="name" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Nome
                                </label>
                                <input
                                    id="name"
                                    type="text"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                    autoComplete="name"
                                />
                                {errors.name && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{errors.name}</p>}
                            </div>

                            <div>
                                <label htmlFor="email" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    E-mail
                                </label>
                                <input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                    autoComplete="username"
                                />
                                {errors.email && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{errors.email}</p>}
                            </div>

                            {mustVerifyEmail && user?.email_verified_at === null && (
                                <div>
                                    <p className="text-sm mt-2 text-gray-800 dark:text-gray-200">
                                        Seu endereço de e-mail não está verificado.
                                    </p>
                                </div>
                            )}

                            <div className="flex items-center gap-4">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
                                >
                                    Salvar alterações
                                </button>
                                {recentlySuccessful && <p className="text-sm text-gray-600 dark:text-gray-400">Salvo.</p>}
                            </div>
                        </form>
                    </section>
                </div>

                {/* Password Update Block */}
                <div className="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4 sm:p-8">
                    <section className="max-w-xl">
                        <header>
                            <h2 className="text-lg font-medium text-gray-900 dark:text-gray-100">Segurança</h2>
                            <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                Garanta que sua conta esteja usando uma senha longa e aleatória para se manter segura.
                            </p>
                        </header>

                        <form onSubmit={submitPassword} className="mt-6 space-y-6">
                            <div>
                                <label htmlFor="current_password" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Senha atual
                                </label>
                                <input
                                    id="current_password"
                                    type="password"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={passwordData.current_password}
                                    onChange={(e) => setPasswordData('current_password', e.target.value)}
                                    autoComplete="current-password"
                                />
                                {passwordErrors.current_password && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{passwordErrors.current_password}</p>}
                            </div>

                            <div>
                                <label htmlFor="password" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Nova senha
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={passwordData.password}
                                    onChange={(e) => setPasswordData('password', e.target.value)}
                                    autoComplete="new-password"
                                />
                                {passwordErrors.password && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{passwordErrors.password}</p>}
                            </div>

                            <div>
                                <label htmlFor="password_confirmation" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Confirmar nova senha
                                </label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={passwordData.password_confirmation}
                                    onChange={(e) => setPasswordData('password_confirmation', e.target.value)}
                                    autoComplete="new-password"
                                />
                                {passwordErrors.password_confirmation && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{passwordErrors.password_confirmation}</p>}
                            </div>

                            <div className="flex items-center gap-4">
                                <button
                                    type="submit"
                                    disabled={passwordProcessing}
                                    className="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
                                >
                                    Atualizar senha
                                </button>
                                {passwordRecentlySuccessful && <p className="text-sm text-gray-600 dark:text-gray-400">Salvo.</p>}
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
