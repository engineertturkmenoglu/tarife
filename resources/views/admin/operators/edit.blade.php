@extends('admin.layouts.app')

@section('title', 'Operatör Düzenle')
@section('heading', 'Operatör Düzenle')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.operators.index') }}" class="text-sm text-slate-500 hover:underline">← Operatörlere dön</a>
    </div>

    <form method="POST" action="{{ route('admin.operators.update', $operator) }}"
          class="max-w-xl bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-medium mb-1">Ad</label>
            <input type="text" name="name" value="{{ old('name', $operator->name) }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Tür</label>
            <input type="text" name="type" value="{{ old('type', $operator->type) }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-400 mt-1">ör. mno (gerçek operatör), mvno (sanal operatör)</p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Web Sitesi</label>
            <input type="url" name="website_url" value="{{ old('website_url', $operator->website_url) }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Affiliate Temel URL</label>
            <input type="url" name="affiliate_base_url" value="{{ old('affiliate_base_url', $operator->affiliate_base_url) }}"
                   placeholder="https://..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $operator->is_active))>
            Aktif (otomatik çekimde işlenir)
        </label>

        <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-5 py-2.5 rounded-lg">
            Kaydet
        </button>
    </form>
@endsection
