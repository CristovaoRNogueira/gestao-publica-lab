import { Head, Link } from '@inertiajs/react';

export default function Welcome() {
    return (
        <>
            <Head title="" />
            <div className="bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 min-h-screen flex flex-col font-sans">
                <header className="w-full flex justify-end p-6">
                    <Link
                        href="/login"
                        className="text-sm font-semibold leading-6 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                    >
                        Acessar sistema <span aria-hidden="true">&rarr;</span>
                    </Link>
                </header>

                <main className="flex-1 flex flex-col items-center justify-center px-6 lg:px-8">
                    <div className="mx-auto max-w-2xl text-center">
                        <div className="mb-8 flex justify-center">
                            <svg
                                className="w-16 h-16 text-blue-600 dark:text-blue-500"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.5"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <rect x="16" y="16" width="6" height="6" rx="1" />
                                <rect x="2" y="16" width="6" height="6" rx="1" />
                                <rect x="9" y="2" width="6" height="6" rx="1" />
                                <path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3" />
                                <path d="M12 12V8" />
                            </svg>
                        </div>
                        <h1 className="text-4xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-6xl mb-2">
                            Bem-vindo ao SGPC
                        </h1>
                        <p className="mt-6 text-lg leading-8 font-medium text-gray-700 dark:text-gray-300">
                            SGPC — Sistema de Gestão de Processos Conectados
                        </p>
                        <p className="mt-2 text-base leading-7 text-gray-500 dark:text-gray-400 max-w-xl mx-auto">
                            Uma plataforma para organizar processos, pessoas e fluxos de trabalho da sua organização.
                        </p>
                        <div className="mt-10 flex items-center justify-center gap-x-6">
                            <Link
                                href="/login"
                                className="rounded-md bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 transition-colors"
                            >
                                Fazer login
                            </Link>
                        </div>
                    </div>
                </main>

                <footer className="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    &copy; 2026 CRN Sistemas
                </footer>
            </div>
        </>
    );
}
