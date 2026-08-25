import { useState, useEffect } from 'react';
import { Link, usePage } from '@inertiajs/react';

interface SidebarProps {
    isOpen: boolean;
    setIsOpen: (isOpen: boolean) => void;
    capabilities: string[];
    currentPath: string;
}

export function Sidebar({ isOpen, setIsOpen, capabilities, currentPath }: SidebarProps) {
    const { auth } = usePage<any>().props;
    const logoUrl = auth.tenant?.logo_url;

    const [openDropdowns, setOpenDropdowns] = useState<Record<string, boolean>>({});

    useEffect(() => {
        if (currentPath.startsWith('/invitations') || currentPath.startsWith('/join-links')) {
            setOpenDropdowns(prev => {
                if (!prev['Convites']) {
                    return { ...prev, 'Convites': true };
                }
                return prev;
            });
        }
    }, [currentPath]);

    const isGlobalContext = currentPath === '/access-denied' || currentPath === '/pending-approval' || currentPath === '/onboarding';

    const operationsItems = [
        {
            name: 'Dashboard',
            href: '/dashboard',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
            ),
            show: !isGlobalContext,
        },
        {
            name: 'Ações',
            href: '/actions',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
            ),
            show: !isGlobalContext && capabilities.includes('actions.view'),
        },
        {
            name: 'Calendário',
            href: '/calendar',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            ),
            show: !isGlobalContext && capabilities.includes('actions.view'),
        },
        {
            name: 'Processos',
            href: '/processes',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                </svg>
            ),
            show: !isGlobalContext && capabilities.includes('processes.view'),
        },
    ];

    const administrationItems = [
        {
            name: 'Unidades',
            href: '/organization-units',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            ),
            show: !isGlobalContext && capabilities.includes('organization_units.view'),
        },
        {
            name: 'Membros',
            href: '/memberships',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            ),
            show: !isGlobalContext && (capabilities.includes('memberships.roles.manage') || capabilities.includes('memberships.manage')),
        },
        {
            name: 'Convites',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            ),
            show: !isGlobalContext && (capabilities.includes('invitations.view') || capabilities.includes('memberships.manage')),
            subItems: [
                {
                    name: 'Convites',
                    href: '/invitations',
                    show: !isGlobalContext && capabilities.includes('invitations.view'),
                },
                {
                    name: 'Links de Acesso',
                    href: '/join-links',
                    show: !isGlobalContext && capabilities.includes('memberships.manage'),
                }
            ]
        },
        {
            name: 'Funções e Permissões',
            href: '/roles',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            ),
            show: !isGlobalContext && capabilities.includes('roles.permissions.manage'),
        },
        {
            name: 'Config. da Organização',
            href: '/settings/organization',
            icon: (
                <svg className="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            ),
            show: !isGlobalContext && capabilities.includes('organization.scope.global'),
        },
    ];

    return (
        <>
            {/* Mobile overlay */}
            {isOpen && (
                <div
                    className="fixed inset-0 z-20 bg-black bg-opacity-50 lg:hidden"
                    onClick={() => setIsOpen(false)}
                ></div>
            )}

            {/* Sidebar container */}
            <div className={`
                fixed inset-y-0 left-0 z-30 w-64 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700
                transform transition-transform duration-300 ease-in-out lg:static lg:translate-x-0 flex flex-col
                ${isOpen ? 'translate-x-0' : '-translate-x-full'}
            `}>
                <div className="flex items-center justify-center h-16 border-b border-gray-200 dark:border-gray-700 overflow-hidden flex-shrink-0">
                    {logoUrl ? (
                        <img src={logoUrl} alt="Logo" className="max-h-12 max-w-full object-contain p-2" />
                    ) : (
                        <span className="text-lg font-bold text-gray-900 dark:text-white">GPLab</span>
                    )}
                </div>

                <div className="overflow-y-auto overflow-x-hidden flex-grow">
                    <nav className="px-4 py-4 space-y-6">
                        {operationsItems.some(item => item.show) && (
                            <div>
                                <h3 className="px-2 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 mb-2">
                                    Operações
                                </h3>
                                <div className="space-y-1">
                                    {operationsItems.map((item) => {
                                        if (!item.show) return null;
                                        const isActive = currentPath.startsWith(item.href);
                                        return (
                                            <Link
                                                key={item.name}
                                                href={item.href}
                                                className={`
                                                    flex items-center px-2 py-2 text-sm font-medium rounded-md group transition-colors
                                                    ${isActive
                                                        ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-400'
                                                        : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white'}
                                                `}
                                            >
                                                {item.icon}
                                                {item.name}
                                            </Link>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

                        {administrationItems.some(item => item.show) && (
                            <div>
                                <h3 className="px-2 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 mb-2">
                                    Administração
                                </h3>
                                <div className="space-y-1">
                                    {administrationItems.map((item) => {
                                        if (!item.show) return null;
                                        if (item.subItems) {
                                            const isDropdownOpen = openDropdowns[item.name] || false;
                                            const isParentActive = item.subItems.some(subItem => subItem.show && currentPath.startsWith(subItem.href));

                                            return (
                                                <div key={item.name} className="space-y-1">
                                                    <button
                                                        onClick={() => setOpenDropdowns(prev => ({ ...prev, [item.name]: !isDropdownOpen }))}
                                                        className={`w-full flex items-center justify-between px-2 py-2 text-sm font-medium rounded-md transition-colors group
                                                            ${isParentActive
                                                                ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-400'
                                                                : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white'
                                                            }`}
                                                    >
                                                        <div className="flex items-center">
                                                            {item.icon}
                                                            {item.name}
                                                        </div>
                                                        <svg
                                                            className={`w-4 h-4 transition-transform duration-200 ${isDropdownOpen ? 'transform rotate-180' : ''} ${isParentActive ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400 group-hover:text-gray-500 dark:text-gray-500 dark:group-hover:text-gray-400'}`}
                                                            fill="none"
                                                            viewBox="0 0 24 24"
                                                            stroke="currentColor"
                                                        >
                                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </button>

                                                    {isDropdownOpen && (
                                                        <div className="pl-10 space-y-1">
                                                            {item.subItems.map(subItem => {
                                                                if (!subItem.show) return null;
                                                                const isSubActive = currentPath.startsWith(subItem.href);
                                                                return (
                                                                    <Link
                                                                        key={subItem.name}
                                                                        href={subItem.href}
                                                                        className={`
                                                                            flex items-center px-2 py-2 text-sm font-medium rounded-md group transition-colors
                                                                            ${isSubActive
                                                                                ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-400'
                                                                                : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white'}
                                                                        `}
                                                                    >
                                                                        {subItem.name}
                                                                    </Link>
                                                                );
                                                            })}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        }

                                        const isActive = item.href && currentPath.startsWith(item.href);
                                        return (
                                            <Link
                                                key={item.name}
                                                href={item.href as string}
                                                className={`
                                                    flex items-center px-2 py-2 text-sm font-medium rounded-md group transition-colors
                                                    ${isActive
                                                        ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-400'
                                                        : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white'}
                                                `}
                                            >
                                                {item.icon}
                                                {item.name}
                                            </Link>
                                        );
                                    })}
                                </div>
                            </div>
                        )}
                    </nav>
                </div>
            </div>
        </>
    );
}
