import { FormEventHandler, useRef, useState } from 'react';
import { Head, useForm, usePage, router } from '@inertiajs/react';
import { AppLayout } from '@/layouts/AppLayout';

interface TenantProps {
    id: number;
    name: string;
    timezone: string;
}

export default function Edit({ tenant, timezones }: { tenant: TenantProps; timezones: string[] }) {
    const { auth } = usePage<any>().props;
    const logoUrl = auth.tenant?.logo_url;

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

    const logoForm = useForm<{ logo: File | null }>({
        logo: null,
    });

    const [previewUrl, setPreviewUrl] = useState<string | null>(logoUrl || null);
    const fileInputRef = useRef<HTMLInputElement>(null);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch('/settings/organization');
    };

    const submitLogo: FormEventHandler = (e) => {
        e.preventDefault();
        logoForm.post('/settings/organization/logo', {
            onSuccess: () => {
                logoForm.reset();
            }
        });
    };

    const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (file) {
            logoForm.setData('logo', file);
            setPreviewUrl(URL.createObjectURL(file));
        }
    };

    const deleteLogo = () => {
        if (window.confirm('Tem certeza que deseja remover a logo?')) {
            router.delete('/settings/organization/logo', {
                onSuccess: () => {
                    setPreviewUrl(null);
                    if (fileInputRef.current) fileInputRef.current.value = '';
                }
            });
        }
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

                <div className="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4 sm:p-8">
                    <section className="max-w-xl">
                        <header>
                            <h2 className="text-lg font-medium text-gray-900 dark:text-gray-100">
                                Identidade Visual
                            </h2>
                            <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                Configure a logo da organização (JPG, PNG, WEBP. Máx 2MB).
                            </p>
                        </header>

                        <form onSubmit={submitLogo} className="mt-6 space-y-6">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Logo da Organização
                                </label>

                                <div className="mt-1 flex items-center space-x-5">
                                    <div className="flex-shrink-0 h-16 w-16 bg-gray-100 dark:bg-gray-700 rounded overflow-hidden flex items-center justify-center border border-gray-200 dark:border-gray-600">
                                        {previewUrl ? (
                                            <img src={previewUrl} alt="Preview" className="h-full w-full object-contain" />
                                        ) : (
                                            <span className="text-gray-500 dark:text-gray-400 font-bold text-xs">GPLab</span>
                                        )}
                                    </div>
                                    <div className="flex flex-col space-y-2">
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/jpg,image/webp"
                                            onChange={handleFileChange}
                                            ref={fileInputRef}
                                            className="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-gray-700 dark:file:text-indigo-300 dark:hover:file:bg-gray-600 cursor-pointer"
                                        />
                                    </div>
                                </div>
                                {logoForm.errors.logo && <p className="mt-2 text-sm text-red-600 dark:text-red-400">{logoForm.errors.logo}</p>}
                            </div>

                            <div className="flex items-center gap-4">
                                <button
                                    type="submit"
                                    disabled={logoForm.processing || !logoForm.data.logo}
                                    className="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
                                >
                                    Salvar logo
                                </button>

                                {logoUrl && (
                                    <button
                                        type="button"
                                        onClick={deleteLogo}
                                        className="inline-flex justify-center py-2 px-4 border border-gray-300 dark:border-gray-600 shadow-sm text-sm font-medium rounded-md text-red-600 dark:text-red-400 bg-white dark:bg-gray-800 hover:bg-red-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                                    >
                                        Remover logo
                                    </button>
                                )}

                                {logoForm.recentlySuccessful && <p className="text-sm text-gray-600 dark:text-gray-400">Salvo.</p>}
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
