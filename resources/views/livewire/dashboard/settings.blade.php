<div>
    <x-dashboard.heading title="Settings" description="Manage your public profile, site sections and account security." />

    <div class="divide-y divide-line">
        <section class="grid grid-cols-1 gap-5 py-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10">
            <div>
                <h2 class="font-semibold text-ink">Profile</h2>
                <p class="mt-1 text-sm text-ink-muted">Your photo, name and bio appear on the About page.</p>
            </div>

            <livewire:dashboard.profile />
        </section>

        <section class="grid grid-cols-1 gap-5 py-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10">
            <div>
                <h2 class="font-semibold text-ink">Site sections</h2>
                <p class="mt-1 text-sm text-ink-muted">Choose what visitors see. Turning a section off also hides it from the dashboard menu, without deleting its content.</p>
            </div>

            <livewire:dashboard.site-sections />
        </section>

        <section class="grid grid-cols-1 gap-5 py-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10">
            <div>
                <h2 class="font-semibold text-ink">Password</h2>
                <p class="mt-1 text-sm text-ink-muted">Use a long, unique password to keep your account secure.</p>
            </div>

            <livewire:dashboard.profile.password />
        </section>
    </div>
</div>
