<div>
    <x-dashboard.heading title="Settings" description="Manage your public profile, site sections and account security." />

    <div class="divide-y divide-line">
        <x-dashboard.settings-section title="Profile" description="Your photo, name and bio appear on the About page.">
            <livewire:dashboard.profile />
        </x-dashboard.settings-section>

        <x-dashboard.settings-section title="Site sections" description="Choose what visitors see. Turning a section off also hides it from the dashboard menu, without deleting its content.">
            <livewire:dashboard.site-sections />
        </x-dashboard.settings-section>

        <x-dashboard.settings-section title="Password" description="Use a long, unique password to keep your account secure.">
            <livewire:dashboard.profile.password />
        </x-dashboard.settings-section>
    </div>
</div>
