@can('queue.reorder')
    @if ($booking->status === \App\Enums\BookingStatus::Arrived)
        <div class="row g-2 mt-2">
            <div class="col-md-4">
                <label class="form-label">سبب تغيير هذا الدور</label>
                <select class="form-select" wire:model="reasons.{{ $booking->id }}">
                    @foreach (\App\Enums\QueuePriorityReason::cases() as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">ملاحظة لهذا المريض</label>
                <input class="form-control" wire:model="notes.{{ $booking->id }}" placeholder="سبب التقديم أو التأخير">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button class="btn btn-soft-secondary" type="button" wire:click="move({{ $booking->id }}, -1)">تقديم</button>
                <button class="btn btn-soft-secondary" type="button" wire:click="move({{ $booking->id }}, 1)">تأخير</button>
            </div>
        </div>
        @error('reasons.'.$booking->id) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        @error('notes.'.$booking->id) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    @endif
@endcan
