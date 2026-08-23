import { FormEventHandler } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';

interface TenantProps {
    id: number;
    name: string;
    timezone: string;
}

export default function Edit({ tenant, timezones }: { tenant: TenantProps; timezones: string[] }) {
    const {
        data,
        setData,
        patch,
        errors,
        processing,
        recentlySuccessful,
    } = useForm({
        name: tenant.name,
        timezone: tenant.timezone,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch('/settings/organization');
    };

    return (
        <AppLayout>
            <Head title="Configurações da Organização" />

            <div className="max-w-7xl mx-auto space-y-6">
                <div className="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4 sm:p-8">
                    <section className="max-w-xl">
                        <header>
                            <h2 className="text-lg font-medium text-gray-900 dark:text-gray-100">
                                Configurações da Organização
                            </h2>
                            <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                Atualize os dados da sua organização.
                            </p>
                        </header>

                        <form onSubmit={submit} className="mt-6 space-y-6">
                            <div>
                                <label htmlFor="name" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Nome da Organização
                                </label>
                                <input
                                    id="name"
                                    type="text"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                                {errors.name && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{errors.name}</p>}
                            </div>

                            <div>
                                <label htmlFor="timezone" className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Timezone
                                </label>
                                <select
                                    id="timezone"
                                    className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                                    value={data.timezone}
                                    onChange={(e) => setData('timezone', e.target.value)}
                                    required
                                >
                                    {timezones.map((tz) => (
                                        <option key={tz} value={tz}>
                                            {tz}
                                        </option>
                                    ))}
                                </select>
                                {errors.timezone && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{errors.timezone}</p>}
                            </div>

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
            </div>
        </AppLayout>
    );
}
