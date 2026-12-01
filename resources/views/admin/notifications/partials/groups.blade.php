@foreach ($notifications->groupBy(fn ($notification) => $notification->created_at->toDateString()) as $date => $dateNotifications)
    @php
        $notificationDate = $dateNotifications->first()->created_at;
        $dateLabel = match (true) {
            $notificationDate->isToday() => 'Today',
            $notificationDate->isYesterday() => 'Yesterday',
            default => $notificationDate->format('l, d M Y'),
        };
    @endphp
    <section class="admin-notification-date-group" data-notification-date-group="{{ $date }}" aria-labelledby="notification-date-{{ $date }}">
        <h2 id="notification-date-{{ $date }}">{{ $dateLabel }}</h2>
        <div data-notification-group-items>
            @foreach ($dateNotifications as $notification)
                @php
                    $notificationIcon = match ($notification->type) {
                        'whatsapp_enquiry' => 'fa-brands fa-whatsapp',
                        'category_selection' => 'fa-solid fa-layer-group',
                        default => 'fa-regular fa-bell',
                    };
                @endphp
                <a class="admin-notification-item{{ $notification->read_at === null ? ' is-unread' : '' }}" href="{{ route('admin.notifications.show', $notification) }}">
                    <span class="admin-notification-item-icon" aria-hidden="true"><i class="{{ $notificationIcon }}"></i></span>
                    <span class="admin-notification-item-copy">
                        <strong>{{ $notification->title }}</strong>
                        <span>{{ $notification->message }}</span>
                        @if ($notification->product)
                            <small>Product: {{ $notification->product->name }}</small>
                        @endif
                    </span>
                    <time datetime="{{ $notification->created_at->toAtomString() }}">{{ $notification->created_at->format('h:i A') }} · {{ $notification->created_at->diffForHumans() }}</time>
                </a>
            @endforeach
        </div>
    </section>
@endforeach
