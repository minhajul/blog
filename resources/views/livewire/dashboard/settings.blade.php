<x-layouts.dashboard>
    <x-dashboard.heading title="Settings" description="Manage your public profile and account security." />

    <div class="mt-6 space-y-3">
        @include('errors.error')
        @include('errors.success')
        @include('errors.message')
    </div>

    <section class="mt-6">
        <x-dashboard.heading title="Profile" description="Update your public name, photo and bio." />
        <div class="mt-6">
            <livewire:dashboard.profile.index/>
        </div>
    </section>

    <section class="mt-10">
        <x-dashboard.heading title="Password" description="Use a long, unique password to keep your account secure." />
        <div class="mt-6">
            <livewire:dashboard.profile.password/>
        </div>
    </section>
</x-layouts.dashboard>
