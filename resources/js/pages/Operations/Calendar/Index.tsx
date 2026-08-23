import React, { useState, useEffect, useRef } from 'react';
import { AppLayout } from '@/layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import momentTimezonePlugin from '@fullcalendar/moment-timezone';
import { getAppTimezone, formatOccurrence, formatGroupedOccurrences } from '../../../utils/date';

interface FilterState {
    status: string;
    priority: string;
    organization_unit_id: string;
    user_id: string;
}

export default function CalendarIndex() {

    const calendarRef = useRef<FullCalendar>(null);
    const [filters, setFilters] = useState<FilterState>({
        status: '',
        priority: '',
        organization_unit_id: '',
        user_id: '',
    });
    
    
    const [currentView, setCurrentView] = useState('');

    const handleDatesSet = (arg: any) => {
        if (arg.view.type !== currentView) {
            setCurrentView(arg.view.type);
            if (currentView !== '') {
                // Not the first load, force refetch because list view modifies data
                calendarRef.current?.getApi().refetchEvents();
            }
        }
    };

    const [isMobile, setIsMobile] = useState(false);

    useEffect(() => {
        const checkMobile = () => {
            setIsMobile(window.innerWidth < 768);
        };
        checkMobile();
        window.addEventListener('resize', checkMobile);
        return () => window.removeEventListener('resize', checkMobile);
    }, []);

    // FullCalendar needs a URL string or a function to fetch events.
    // We'll use a function so we can append filters easily.
    const eventsFunction = async (fetchInfo: any, successCallback: any, failureCallback: any) => {
        const params = new URLSearchParams();
        params.append('start', fetchInfo.startStr);
        params.append('end', fetchInfo.endStr);
        if (filters.status) params.append('status', filters.status);
        if (filters.priority) params.append('priority', filters.priority);
        if (filters.organization_unit_id) params.append('organization_unit_id', filters.organization_unit_id);
        if (filters.user_id) params.append('user_id', filters.user_id);

        // Append view type to bust FullCalendar cache if we switch between list and grid
        const viewType = calendarRef.current?.getApi().view.type || 'dayGridMonth';
        params.append('_view', viewType);

        try {
            const response = await fetch(`/calendar/events?${params.toString()}`);
            if (!response.ok) throw new Error('Failed to fetch events');
            const data = await response.json();
            
            const isList = viewType.startsWith('list');
            
            let formattedData = data.map((event: any) => {
                // Store original in extendedProps
                event.extendedProps = {
                    ...event.extendedProps,
                    original_start: event.start,
                    original_end: event.end,
                    unit: event.unit,
                    action_id: event.action_id
                };
                
                // If list view, drop 'end' so it doesn't split across days
                if (isList && event.end) {
                    delete event.end;
                }
                
                return event;
            });

            if (isList) {
                const grouped = [];
                const map = new Map();
                for (const evt of formattedData) {
                    const localDateStr = new Date(evt.extendedProps.original_start).toLocaleDateString('pt-BR', { timeZone: getAppTimezone() });
                    
                    let isMultiDay = false;
                    if (evt.extendedProps.original_end && !evt.allDay) {
                        const localEndStr = new Date(evt.extendedProps.original_end).toLocaleDateString('pt-BR', { timeZone: getAppTimezone() });
                        if (localDateStr !== localEndStr) isMultiDay = true;
                    }

                    if (isMultiDay || evt.allDay) {
                        evt.extendedProps.is_grouped = false;
                        grouped.push(evt);
                        continue;
                    }

                    const key = `${evt.action_id}_${localDateStr}`;
                    if (map.has(key)) {
                        const existing = map.get(key);
                        existing.extendedProps.grouped_occurrences.push({
                            start_at: evt.extendedProps.original_start,
                            end_at: evt.extendedProps.original_end,
                            all_day: evt.allDay
                        });
                    } else {
                        evt.extendedProps.is_grouped = true;
                        evt.extendedProps.grouped_occurrences = [{
                            start_at: evt.extendedProps.original_start,
                            end_at: evt.extendedProps.original_end,
                            all_day: evt.allDay
                        }];
                        map.set(key, evt);
                        grouped.push(evt);
                    }
                }
                formattedData = grouped;
            }

            successCallback(formattedData);
        } catch (error) {
            failureCallback(error);
        }
    };

    // When filters change, refetch events
    useEffect(() => {
        if (calendarRef.current) {
            calendarRef.current.getApi().refetchEvents();
        }
    }, [filters]);

    const handleEventClick = (clickInfo: any) => {
        const actionId = clickInfo.event.extendedProps.action_id;
        if (actionId) {
            router.get(`/actions/${actionId}`);
        }
    };

    return (
        <>
            <Head title="Calendário de Atividades" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {/* Filters */}
                    <div className="bg-white dark:bg-gray-800 p-4 shadow sm:rounded-lg">
                        <div className="flex flex-col md:flex-row md:items-center gap-4">
                            <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300 w-full md:w-auto shrink-0">Filtros:</h3>
                            <div className="grid grid-cols-2 md:flex md:flex-wrap gap-4 flex-1">
                                <select
                                    value={filters.status}
                                    onChange={e => setFilters({ ...filters, status: e.target.value })}
                                    className="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm sm:text-sm"
                                >
                                    <option value="">Status: Todos</option>
                                    <option value="open">Pendente</option>
                                    <option value="in_progress">Em Andamento</option>
                                    <option value="completed">Concluída</option>
                                </select>

                                <select
                                    value={filters.priority}
                                    onChange={e => setFilters({ ...filters, priority: e.target.value })}
                                    className="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm sm:text-sm"
                                >
                                    <option value="">Prioridade: Todas</option>
                                    <option value="low">Baixa</option>
                                    <option value="medium">Média</option>
                                    <option value="high">Alta</option>
                                </select>
                                
                                {/* Unit and Responsible would normally require loading options from the server, 
                                    keeping it simple as per instructions, or we could leave them as placeholders if we don't have the data.
                                    For now we'll just show status and priority which are static. */}
                            </div>
                        </div>
                    </div>

                    {/* Calendar */}
                    <div className="bg-white dark:bg-gray-800 p-4 shadow sm:rounded-lg overflow-hidden">
                        <div className="fc-theme-standard">
                            <FullCalendar
                                ref={calendarRef}
                                plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin, listPlugin, momentTimezonePlugin]}
                                initialView={isMobile ? 'listWeek' : 'dayGridMonth'}
                                headerToolbar={{
                                    left: 'prev,next today',
                                    center: 'title',
                                    right: isMobile ? 'listWeek,timeGridDay' : 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
                                }}
                                buttonText={{
                                    today: 'Hoje',
                                    month: 'Mês',
                                    week: 'Semana',
                                    day: 'Dia',
                                    list: 'Agenda'
                                }}
                                allDayText="Dia int."
                                locale="pt-br"
                                timeZone={getAppTimezone()}
                                
                                events={eventsFunction}
                                datesSet={handleDatesSet}
                                eventClick={handleEventClick}
                                eventContent={(arg) => {
                                    const title = arg.event.title;
                                    const isList = arg.view.type.startsWith('list');
                                    
                                    if (isList) {
                                        let timeDisplay = '';
                                        if (arg.event.extendedProps.is_grouped && arg.event.extendedProps.grouped_occurrences) {
                                            const formattedArray = formatGroupedOccurrences(arg.event.extendedProps.grouped_occurrences);
                                            timeDisplay = formattedArray[0].times;
                                        } else {
                                            const origStart = arg.event.extendedProps.original_start;
                                            const origEnd = arg.event.extendedProps.original_end;
                                            const allDay = arg.event.allDay;
                                            timeDisplay = formatOccurrence(origStart, origEnd, allDay).split(' · ').slice(1).join(' · ') || (allDay ? 'Dia inteiro' : '');
                                        }

                                        return (
                                            <div className="flex flex-col p-1">
                                                <div className="font-semibold text-gray-900 dark:text-gray-100 text-sm whitespace-normal mb-0.5">{title}</div>
                                                <div className="text-xs text-primary-600 dark:text-primary-400 font-medium">{timeDisplay}</div>
                                                {arg.event.extendedProps.unit && (
                                                    <div className="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5">{arg.event.extendedProps.unit}</div>
                                                )}
                                            </div>
                                        );
                                    }

                                    const timeDisplay = arg.timeText;

                                    if (arg.view.type === 'dayGridMonth') {
                                        return (
                                            <div className="overflow-hidden text-ellipsis whitespace-nowrap text-xs p-0.5">
                                                {timeDisplay && <span className="font-semibold mr-1">{timeDisplay}</span>}
                                                <span>{title}</span>
                                            </div>
                                        );
                                    }
                                    
                                    const isTimeGrid = arg.view.type.startsWith('timeGrid');

                                    if (isTimeGrid && !arg.event.allDay && (!arg.isStart || !arg.isEnd)) {
                                        let customTimeDisplay = timeDisplay;
                                        let continuationLabel = null;
                                        let titleClasses = "truncate";
                                        
                                        const origStart = arg.event.extendedProps.original_start;
                                        const origEnd = arg.event.extendedProps.original_end;
                                        
                                        const formatTime = (isoString: string) => {
                                            if (!isoString) return '';
                                            return new Date(isoString).toLocaleTimeString('pt-BR', { timeZone: getAppTimezone(), hour: '2-digit', minute: '2-digit' });
                                        };

                                        if (arg.isStart && !arg.isEnd) {
                                            customTimeDisplay = `${formatTime(origStart)} →`;
                                            continuationLabel = "continua ↘";
                                        } else if (!arg.isStart && arg.isEnd) {
                                            customTimeDisplay = `→ ${formatTime(origEnd)}`;
                                            continuationLabel = "continuação";
                                            titleClasses = "truncate italic opacity-90";
                                        } else if (!arg.isStart && !arg.isEnd) {
                                            customTimeDisplay = "Dia todo (cont.)";
                                            continuationLabel = "continuação";
                                            titleClasses = "truncate italic opacity-90";
                                        }

                                        return (
                                            <div className="flex flex-col text-xs p-1 h-full relative">
                                                <div className="font-semibold">{customTimeDisplay}</div>
                                                <div className={titleClasses}>{title}</div>
                                                {arg.event.extendedProps.unit && (
                                                    <div className="text-[10px] opacity-75 truncate">{arg.event.extendedProps.unit}</div>
                                                )}
                                                {continuationLabel && (
                                                    <div className="mt-auto pt-0.5 text-[9px] font-medium opacity-80 text-right">
                                                        {continuationLabel}
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    }

                                    // Default for other views (and single-day timeGrid)
                                    return (
                                        <div className="flex flex-col text-xs p-1">
                                            {timeDisplay && <div className="font-semibold">{timeDisplay}</div>}
                                            <div className="truncate">{title}</div>
                                            {arg.event.extendedProps.unit && (
                                                <div className="text-[10px] opacity-75 truncate">{arg.event.extendedProps.unit}</div>
                                            )}
                                        </div>
                                    );
                                }}
                                height="auto"
                                navLinks={true}
                                lazyFetching={false}
                                views={{
                                    list: { displayEventTime: false }
                                }}
                                stickyHeaderDates={true}
                                dayMaxEvents={true}
                            />
                        </div>
                    </div>
                </div>
            </div>
            <style>{`
                .fc-theme-standard .fc-button-primary {
                    background-color: var(--color-primary-600, #4f46e5);
                    border-color: var(--color-primary-600, #4f46e5);
                }
                .fc-theme-standard .fc-button-primary:hover {
                    background-color: var(--color-primary-700, #4338ca);
                    border-color: var(--color-primary-700, #4338ca);
                }
                .fc-theme-standard .fc-button-primary:disabled {
                    background-color: var(--color-primary-400, #818cf8);
                    border-color: var(--color-primary-400, #818cf8);
                }
                .fc-theme-standard .fc-button-active {
                    background-color: var(--color-primary-800, #3730a3) !important;
                    border-color: var(--color-primary-800, #3730a3) !important;
                }
                .dark .fc-theme-standard td, .dark .fc-theme-standard th {
                    border-color: #374151;
                }
                .dark .fc-col-header-cell-cushion, .dark .fc-daygrid-day-number {
                    color: #e5e7eb;
                }
                .dark .fc-list-day-cushion {
                    background-color: #1f2937;
                }
                .dark .fc-list-event:hover td {
                    background-color: #374151;
                }
                .dark .fc-list-event-title a {
                    color: #e5e7eb;
                }
            `}</style>
        </>
    );
}

CalendarIndex.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
