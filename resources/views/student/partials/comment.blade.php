{{-- កាត comment មួយ (ប្រើទាំងពេលបង្ហាញទំព័រ និងពេល post តាម AJAX)  ត្រូវការ $comment, $course --}}
<div id="comment-{{ $comment->id }}" class="p-4 bg-gray-50 rounded-xl border border-gray-100 flex items-start justify-between gap-3 transition-opacity duration-200">
    <div class="space-y-1 min-w-0">
        <div class="flex items-center gap-2">
            <span class="font-bold text-xs text-gray-900">{{ $comment->user->name ?? __('User') }}</span>
            @if($comment->user_id === $course->teacher_id)
                <span class="px-2 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full">{{ __('Instructor') }}</span>
            @endif
            <span class="text-[11px] text-gray-400">{{ $comment->created_at->diffForHumans() }}</span>
        </div>
        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed break-words">{{ $comment->comment }}</p>
    </div>

    @if($comment->user_id === auth()->id() || auth()->user()->role === 'admin')
        <form action="{{ route('lessons.comments.destroy', $comment->id) }}" method="POST" class="js-comment-delete shrink-0"
              data-confirm="{{ __('This comment will be removed for everyone.') }}" data-confirm-title="{{ __('Delete this comment?') }}" data-confirm-ok="{{ __('Delete') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-[11px] text-red-500 hover:text-red-700 font-semibold">{{ __('Delete') }}</button>
        </form>
    @endif
</div>
