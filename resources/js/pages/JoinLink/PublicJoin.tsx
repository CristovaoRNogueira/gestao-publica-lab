import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { translateAuthError } from '@/utils/translations';

interface PageProps {
    token: string;
    tenant_name: string;
    role_name: string;
    unit_name: string | null;
}

export default function PublicJoin({ token, tenant_name, role_name, unit_name }: PageProps) {
    const { auth, flash } = usePage<any>().props;
    const { data, setData, post, processing, errors } = useForm({
        name: auth?.user?.name || '',
        email: auth?.user?.email || '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/join/${token}`);
    };

    return (
        <>
            <Head title="Solicitar Acesso" />
            <div className="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-900">
                <div className="w-full max-w-md p-8 bg-white dark:bg-gray-800 rounded-lg shadow-md">
                    <div className="text-center mb-6">
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white mb-2">SGPC</h1>
                        <p className="text-gray-600 dark:text-gray-400">
                            Você foi convidado(a) para participar da organização <span className="font-semibold">{tenant_name}</span>.
                        </p>
                        <p className="text-sm text-gray-500 dark:text-gray-500 mt-2">
                            Função: {role_name} {unit_name ? `(${unit_name})` : '(Acesso Global)'}
                        </p>
                    </div>

                    {flash?.error && (
                        <div className="mb-4 bg-red-50 dark:bg-red-900 border-l-4 border-red-400 p-4">
                            <div className="flex">
                                <div className="ml-3">
                                    <p className="text-sm text-red-700 dark:text-red-200">
                                        {flash.error}
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}

                    {auth?.user ? (
                        <form onSubmit={handleSubmit} className="space-y-6">
                            <div className="bg-gray-50 dark:bg-gray-700 p-4 rounded-md text-center">
                                <p className="text-sm text-gray-700 dark:text-gray-300">
                                    Você está logado(a) como <span className="font-bold">{auth.user.name}</span> ({auth.user.email}).
                                </p>
                            </div>
                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
                            >
                                Confirmar solicitação de acesso
                            </button>
                            <div className="text-center">
                                <Link href="/logout" method="post" as="button" className="text-sm text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300">
                                    Não é você? Sair
                                </Link>
                            </div>
                        </form>
                    ) : (
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="bg-blue-50 dark:bg-blue-900/30 p-4 rounded-md mb-4">
                                <p className="text-sm text-blue-700 dark:text-blue-300">
                                    Preencha os dados abaixo para criar sua conta. Se você já tem uma conta, <Link href="/login" className="font-bold underline hover:text-blue-800 dark:hover:text-blue-200">faça login primeiro</Link> para solicitar acesso.
                                </p>
                            </div>

                            <div>
                                <label htmlFor="name" className="block text-sm font-medium text-gray-700 dark:text-gray-300">Nome completo</label>
                                <input
                                    id="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    className="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    required
                                />
                                {errors.name && <p className="mt-1 text-sm text-red-600 dark:text-red-400">{errors.name}</p>}
                            </div>

                            <div>
                                <label htmlFor="email" className="block text-sm font-medium text-gray-700 dark:text-gray-300">E-mail</label>
                                <input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    className="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    required
                                />
                                {errors.email && <p className="mt-1 text-sm text-red-600 dark:text-red-400">{errors.email}</p>}
                            </div>

                            <div>
                                <label htmlFor="password" className="block text-sm font-medium text-gray-700 dark:text-gray-300">Senha</label>
                                <input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    className="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    required
                                />
                                {errors.password && <p className="mt-1 text-sm text-red-600 dark:text-red-400">{translateAuthError(errors.password)}</p>}
                            </div>

                            <div>
                                <label htmlFor="password_confirmation" className="block text-sm font-medium text-gray-700 dark:text-gray-300">Confirmar Senha</label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    className="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    required
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
                            >
                                {processing ? 'Enviando...' : 'Solicitar acesso'}
                            </button>
                        </form>
                    )}
                </div>
            </div>
        </>
    );
}
