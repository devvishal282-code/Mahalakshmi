@extends('admin.adminLayout')

@section('title', 'Notifications | Mahalakshmi Admin')

@section('content')
    <section class="admin-notifications-page" aria-labelledby="admin-notifications-title">
        <div class="admin-notifications-heading">
            <div>
                <p class="admin-dashboard-eyebrow">STORE ACTIVITY</p>
                <h1 id="admin-notifications-title">Notifications</h1>
                <p>WhatsApp product enquiries and future store alerts appear here.</p>
            </div>
            @if ($unreadAdminNotificationCount > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button class="admin-notifications-read-button" type="submit">Mark all as read</button>
                </form>
            @endif
        </div>

        <div class="admin-notifications-list" data-notification-groups>
            @if ($notifications->isNotEmpty())
                @include('admin.notifications.partials.groups', ['notifications' => $notifications->getCollection()])
            @else
                <div class="admin-notifications-empty">
                    <i class="fa-regular fa-bell" aria-hidden="true"></i>
                    <h2>No notifications yet</h2>
                    <p>New WhatsApp product enquiries will appear here.</p>
                </div>
            @endif
        </div>

        @if ($notifications->hasMorePages())
            <div class="admin-notifications-pagination" data-notification-pagination>
                <button type="button" class="admin-notifications-load-more" data-notification-load-more data-next-page-url="{{ $notifications->nextPageUrl() }}">
                    <span>Load more</span>
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
                <p class="admin-notifications-load-error" data-notification-load-error role="alert" hidden></p>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const groupsContainer = document.querySelector('[data-notification-groups]');
            const pagination = document.querySelector('[data-notification-pagination]');
            const loadMoreButton = document.querySelector('[data-notification-load-more]');
            const loadError = document.querySelector('[data-notification-load-error]');

            if (!groupsContainer || !pagination || !loadMoreButton) {
                return;
            }

            const appendGroups = (html) => {
                const template = document.createElement('template');
                template.innerHTML = html.trim();

                template.content.querySelectorAll('[data-notification-date-group]').forEach((incomingGroup) => {
                    const dateKey = incomingGroup.dataset.notificationDateGroup;
                    const existingGroup = Array.from(groupsContainer.querySelectorAll('[data-notification-date-group]'))
                        .find((group) => group.dataset.notificationDateGroup === dateKey);

                    if (existingGroup) {
                        existingGroup.querySelector('[data-notification-group-items]')
                            ?.append(...incomingGroup.querySelector('[data-notification-group-items]').children);
                    } else {
                        groupsContainer.append(incomingGroup);
                    }
                });
            };

            loadMoreButton.addEventListener('click', async () => {
                const nextPageUrl = loadMoreButton.dataset.nextPageUrl;

                if (!nextPageUrl) {
                    pagination.remove();
                    return;
                }

                loadMoreButton.disabled = true;
                loadMoreButton.classList.add('is-loading');
                loadMoreButton.querySelector('span').textContent = 'Loading…';
                loadError.hidden = true;

                try {
                    const response = await fetch(nextPageUrl, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error(`Notification request failed with status ${response.status}`);
                    }

                    const payload = await response.json();
                    appendGroups(payload.html);

                    if (payload.next_page_url) {
                        loadMoreButton.dataset.nextPageUrl = payload.next_page_url;
                    } else {
                        pagination.remove();
                    }
                } catch (error) {
                    loadError.textContent = 'Notifications could not be loaded. Please try again.';
                    loadError.hidden = false;
                } finally {
                    loadMoreButton.disabled = false;
                    loadMoreButton.classList.remove('is-loading');
                    loadMoreButton.querySelector('span').textContent = 'Load more';
                }
            });
        })();
    </script>
@endpush
