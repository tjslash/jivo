@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('audit-logs') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Журнал действий</h1>
        <div class="sub">Аудит событий по диалогам, контактам и сотрудникам</div>

        <form class="filters" method="GET" action="{{ route('audit-logs.index') }}">
            <input
                type="datetime-local"
                name="from"
                aria-label="С даты и времени"
                value="{{ $filters['from'] ?? '' }}"
            />
            <input
                type="datetime-local"
                name="to"
                aria-label="По дату и время"
                value="{{ $filters['to'] ?? '' }}"
            />
            <select name="user_id" aria-label="Сотрудник">
                <option value="">Все сотрудники</option>
                @foreach ($users as $employee)
                    <option value="{{ $employee->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $employee->id)>
                        {{ $employee->name }}
                    </option>
                @endforeach
            </select>
            <select name="department_id" aria-label="Отдел">
                <option value="">Все отделы</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $department->id)>
                        {{ $department->name }}
                    </option>
                @endforeach
            </select>
            <input
                type="search"
                name="action"
                list="audit-action-codes"
                placeholder="Код действия"
                aria-label="Код действия"
                value="{{ $filters['action'] ?? '' }}"
            />
            <datalist id="audit-action-codes">
                @foreach ($actionLabels as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </datalist>
            <input
                type="search"
                name="ip_address"
                placeholder="IP-адрес"
                aria-label="IP-адрес"
                value="{{ $filters['ip_address'] ?? '' }}"
            />
            <select name="entity_type" aria-label="Тип объекта">
                <option value="">Все объекты</option>
                @foreach ($entityTypes as $type => $label)
                    <option value="{{ $type }}" @selected(($filters['entity_type'] ?? '') === $type)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <input
                type="number"
                name="entity_id"
                min="1"
                placeholder="ID диалога/объекта"
                aria-label="ID диалога или объекта"
                value="{{ $filters['entity_id'] ?? '' }}"
            />
            <input
                type="search"
                name="search"
                placeholder="Поиск по деталям"
                aria-label="Поиск по деталям"
                value="{{ $filters['search'] ?? '' }}"
            />
            <button class="btn small" type="submit">Фильтр</button>
            <a class="btn small" href="{{ route('audit-logs.index') }}">Сбросить</a>
        </form>

        <div class="panel">
            <div class="access-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Время</th>
                            <th>Сотрудник</th>
                            <th>Отдел</th>
                            <th>Действие</th>
                            <th>Объект</th>
                            <th>IP-адрес</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at?->format('d.m.Y H:i:s') }}</td>
                                <td>{{ $log->user?->name ?? 'Система' }}</td>
                                <td>{{ $log->department?->name ?? '—' }}</td>
                                <td>
                                    <span class="chip">{{ $actionLabels[$log->action] ?? $log->action }}</span>
                                </td>
                                <td>
                                    @if ($log->entity_type !== null)
                                        {{ $entityTypes[$log->entity_type] ?? class_basename($log->entity_type) }}
                                        #{{ $log->entity_id }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $log->payload['ip_address'] ?? '—' }}</td>
                            </tr>
                            @if ($log->payload !== null && $log->payload !== [])
                                <tr>
                                    <td colspan="7">
                                        <details>
                                            <summary>Показать детали</summary>
                                            <pre>{{ json_encode($log->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre>
                                        </details>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center;">Записей по выбранным условиям нет.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="access-pages">
            {{ $logs->onEachSide(1)->links() }}
        </div>
    </section>
@endsection
