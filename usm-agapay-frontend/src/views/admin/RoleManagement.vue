<template>
  <div class="app-page">
    <AppPageHeader
      kicker="IDENTITY"
      title="Roles & Permissions"
      subtitle="Manage system roles and assign permissions to control access to administrative modules."
    />

    <div
      class="flex flex-col lg:flex-row lg:h-[calc(100vh-14rem)] min-h-0 lg:min-h-[600px] rounded-2xl border border-border/60 bg-card/60 backdrop-blur-xl shadow-xl shadow-black/5 mt-6 overflow-hidden relative"
    >
      <!-- Left Sidebar: Roles List -->
      <aside
        class="w-full lg:w-64 lg:flex-none xl:w-72 flex flex-col lg:border-r border-b lg:border-b-0 border-border/50 bg-background/40 shrink-0 z-10 max-h-[45vh] lg:max-h-none"
      >
        <header class="px-5 h-14 border-b border-border/50 shrink-0 bg-background/20 flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <Shield class="text-muted-foreground" :size="16" />
            <h2 class="text-lg font-semibold text-foreground">Roles</h2>
          </div>
          <button
            v-if="canCreate"
            type="button"
            class="btn btn-primary rounded-full px-4 h-8 text-xs shadow-lg shadow-primary/20 hover:shadow-primary/40 transition-all duration-300"
            @click="openCreateRole"
          >
            <Plus :size="14" aria-hidden="true" class="mr-1.5" />
            New Role
          </button>
        </header>

        <div class="flex-1 overflow-y-auto custom-scrollbar p-2">
          <div v-if="rolesStore.loading" class="space-y-3">
            <div
              v-for="i in 5"
              :key="i"
              class="h-12 bg-muted/40 animate-pulse rounded-xl"
            ></div>
          </div>
          <div v-else class="space-y-1">
            <button
              v-for="role in rolesStore.roles"
              :key="role.id"
              class="w-full text-left px-2.5 py-2 rounded-lg transition-all duration-300 flex flex-col relative overflow-hidden group"
              :class="
                selectedRole?.id === role.id
                  ? 'bg-primary shadow-md shadow-primary/20'
                  : 'hover:bg-muted/60 bg-transparent'
              "
              @click="selectRole(role)"
            >
              <!-- Animated background gradient for selected state -->
              <div
                v-if="selectedRole?.id === role.id"
                class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent opacity-50"
              ></div>

              <div class="relative z-10 flex items-center gap-1 h-5">
                <span
                  class="font-semibold text-xs tracking-wide truncate min-w-0 flex-1"
                  :class="
                    selectedRole?.id === role.id
                      ? 'text-primary-foreground'
                      : 'text-foreground group-hover:text-primary transition-colors'
                  "
                  >{{ role.name }}</span
                >
                <div
                  v-if="
                    selectedRole?.id === role.id &&
                    (canEdit || canClone || canDelete)
                  "
                  class="absolute -right-1 top-1/2 -translate-y-1/2 role-action-menu-on-primary"
                >
                  <TableActionMenu v-slot="{ close }">
                    <button v-if="canClone" type="button" @click="() => { openCloneConfirm(); close(); }">
                      <Copy :size="14" class="text-muted-foreground mr-1" /> Clone Role
                    </button>
                    <button v-if="canEdit" type="button" @click="() => { openEditRole(); close(); }">
                      <Pencil :size="14" class="text-muted-foreground mr-1" /> Edit Role
                    </button>
                    <button v-if="canDelete && !isSelectedRoleBuiltIn" type="button" @click="() => { openDeleteConfirm(); close(); }" class="text-danger">
                      <Trash2 :size="14" class="text-danger mr-1" /> Delete Role
                    </button>
                  </TableActionMenu>
                </div>
              </div>

              <span
                class="relative z-10 text-[11px] mt-0.5 line-clamp-1"
                :class="
                  selectedRole?.id === role.id
                    ? 'text-primary-foreground/80'
                    : 'text-muted-foreground/70'
                "
                >{{ role.description || "No description provided." }}</span
              >

              <div class="relative z-10 mt-1 flex items-center justify-between">
                <span
                  class="text-[10px] flex items-center gap-1 font-medium"
                  :class="
                    selectedRole?.id === role.id
                      ? 'text-primary-foreground/70'
                      : 'text-muted-foreground/60'
                  "
                >
                  <Users :size="10" aria-hidden="true" />
                  {{ role.users_count ?? 0 }}
                </span>
              </div>
            </button>
          </div>
        </div>
      </aside>

      <!-- Right Main Content: Permissions -->
      <main
        class="flex-1 flex flex-col overflow-hidden bg-background/20 relative"
      >
        <div
          v-if="saveError"
          class="absolute top-4 left-1/2 -translate-x-1/2 z-50 bg-destructive/10 backdrop-blur-md border border-destructive/30 text-destructive px-5 py-2.5 rounded-full text-sm font-medium flex items-center shadow-lg shadow-destructive/10 transform transition-all duration-300"
        >
          <span class="mr-4">{{ saveError }}</span>
          <button
            @click="saveError = null"
            class="hover:bg-destructive/20 p-1 rounded-full transition-colors"
          >
            <X :size="14" />
          </button>
        </div>

        <template v-if="selectedRole">
          <!-- Main Header — two-row layout for breathing room -->
          <header class="border-b border-border/50 bg-card/40 shrink-0 backdrop-blur-sm z-10">
            <!-- Row 1: Role context + permission count + search -->
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 sm:px-5 py-3 h-auto sm:h-14">
              <div class="flex items-center gap-3 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                  <Key class="text-primary shrink-0" :size="16" />
                  <h2 class="text-base font-semibold text-foreground truncate">
                    Permissions
                  </h2>
                </div>
                <span class="shrink-0 inline-flex items-center gap-1.5 bg-primary/10 text-primary font-semibold px-2.5 py-1 rounded-full text-xs border border-primary/20">
                  <Key :size="12" aria-hidden="true" />
                  {{ selectedPermissionsCount }} / {{ totalPermissionsCount }} permissions
                </span>

                <!-- Presentation Profile — frontend composition metadata
                     (never authorization). Built-in roles ship predefined. -->
                <div
                  v-if="false"
                  class="shrink-0 flex items-center gap-1.5"
                  :title="profileDescription"
                >
                  <span class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground hidden xl:block">
                    {{ t('presentationProfiles.label') }}
                  </span>
                  <select
                    v-model="form.presentationProfile"
                    :disabled="isSelectedRoleBuiltIn || !canEdit"
                    aria-label="Presentation profile"
                    class="h-8 rounded-full bg-muted/40 border border-border/50 pl-3 pr-8 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary/50 disabled:opacity-60 disabled:cursor-not-allowed appearance-none"
                  >
                    <option
                      v-for="p in presentationProfiles"
                      :key="p.id"
                      :value="p.id"
                    >
                      {{ t(p.labelKey) }}
                    </option>
                  </select>
                </div>
              </div>

              <div class="flex items-center gap-2">
                <div class="relative hidden md:block w-64 shrink-0">
                  <Search
                    :size="15"
                    class="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted-foreground/60"
                    aria-hidden="true"
                  />
                  <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Search permissions..."
                    class="w-full bg-muted/40 border border-border/50 rounded-full pl-10 pr-4 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary/50 transition-all placeholder:text-muted-foreground/50"
                  />
                </div>
                <button
                  v-if="canEdit"
                  class="btn btn-primary rounded-full w-36 h-8 text-xs justify-center shadow-lg shadow-primary/20 hover:shadow-primary/40 transition-all duration-300 shrink-0"
                  :disabled="rolesStore.loading || !hasChanges"
                  @click="openSaveConfirm"
                >
                  <Save :size="14" class="mr-1.5" /> Save Changes
                </button>
              </div>
            </div>

            <!-- Row 2: Action toolbar -->
            <div class="flex items-center justify-end gap-2 px-5 h-11 border-t border-border/30 bg-muted/10">
              <button
                v-if="canEdit"
                class="btn btn-ghost rounded-full px-3.5 h-8 text-xs font-medium hover:bg-muted/60 transition-all duration-200"
                @click="selectAllPermissions"
              >
                <CheckCheck :size="14" class="mr-1.5" /> Select All
              </button>
              <button
                v-if="canRestore"
                class="btn btn-ghost rounded-full px-3.5 h-8 text-xs font-medium hover:bg-muted/60 transition-all duration-200"
                @click="openRestoreDefaultsConfirm"
              >
                <RotateCcw :size="14" class="mr-1.5" /> Restore Defaults
              </button>
            </div>
          </header>

          <!-- Permissions Content -->
          <div class="flex-1 overflow-y-auto custom-scrollbar relative">
            <!-- Dependency Summary Banner -->
            <div
              v-if="dependencySummary.autoAdded.length > 0"
              class="mx-3 mt-3 p-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg"
            >
              <div class="flex items-start gap-2">
                <Link2
                  :size="14"
                  class="text-amber-600 dark:text-amber-400 mt-0.5 shrink-0"
                />
                <div class="text-xs">
                  <p class="font-semibold text-amber-700 dark:text-amber-300">
                    Dependencies Auto-Selected
                  </p>
                  <p class="text-amber-600/80 dark:text-amber-400/80 mt-1">
                    {{ dependencySummary.autoAdded.length }} prerequisite
                    permission(s) were automatically added to maintain
                    consistency.
                  </p>
                  <div class="flex flex-wrap gap-1 mt-2">
                    <span
                      v-for="dep in dependencySummary.autoAdded.slice(0, 5)"
                      :key="dep"
                      class="inline-flex items-center px-1.5 py-0.5 bg-amber-100 dark:bg-amber-800/30 rounded text-[10px] font-medium text-amber-700 dark:text-amber-300"
                    >
                      {{ getPermissionName(dep) }}
                    </span>
                    <span
                      v-if="dependencySummary.autoAdded.length > 5"
                      class="text-[10px] text-amber-600 dark:text-amber-400"
                      >+{{ dependencySummary.autoAdded.length - 5 }} more</span
                    >
                  </div>
                </div>
              </div>
            </div>
            <div class="p-3 space-y-3 pb-8">
              <div
                v-for="group in filteredGroups"
                :key="group.key"
                class="bg-card/40 border border-border/40 rounded-xl overflow-hidden hover:border-border/80 transition-colors duration-300 shadow-sm"
              >
                <div
                  class="flex items-center px-3 py-2 bg-muted/10 hover:bg-muted/30 transition-colors cursor-pointer"
                  @click="
                    group.items.length > 1
                      ? toggleGroupExpand(group.key)
                      : toggleGroupSelect(group)
                  "
                >
                  <button
                    v-if="group.items.length > 1"
                    class="text-muted-foreground hover:text-foreground transition-transform duration-300 mr-2 flex items-center justify-center w-5 h-5 rounded-full hover:bg-muted/50"
                    :class="{ 'rotate-90': expandedGroups[group.key] }"
                  >
                    <ChevronRight :size="16" />
                  </button>
                  <div v-else class="w-6"></div>

                  <button
                    class="mr-3 flex items-center justify-center w-4 h-4 rounded-md border transition-all duration-200"
                    :disabled="!canEdit"
                    :class="
                      isGroupAllSelected(group)
                        ? 'bg-primary text-primary-foreground border-primary shadow-sm shadow-primary/30'
                        : isGroupSomeSelected(group)
                          ? 'bg-primary/20 text-primary border-primary/40'
                          : 'bg-transparent border-border hover:border-primary/50 text-transparent'
                    "
                    @click.stop="toggleGroupSelect(group)"
                  >
                    <Check
                      v-if="isGroupAllSelected(group)"
                      :size="12"
                      stroke-width="3"
                    />
                    <Minus
                      v-else-if="isGroupSomeSelected(group)"
                      :size="12"
                      stroke-width="3"
                    />
                  </button>

                  <span
                    class="text-xs font-bold uppercase text-foreground tracking-wider flex-1"
                    >{{ group.label }}</span
                  >
                  <span
                    v-if="group.items.length > 1"
                    class="text-[10px] font-semibold text-muted-foreground bg-background border border-border/50 px-2 py-0.5 rounded-full shadow-sm"
                    >{{ getGroupSelectedCount(group) }} /
                    {{ group.items.length }}</span
                  >
                </div>

                <div
                  v-if="group.items.length > 1"
                  v-show="expandedGroups[group.key]"
                  class="bg-background/30 border-t border-border/30 p-1 space-y-0.5"
                >
                  <label
                    v-for="item in group.items"
                    :key="item.slug"
                    class="flex items-start px-2 py-1 cursor-pointer hover:bg-muted/40 rounded-lg transition-all duration-200 group"
                    :class="{
                      'opacity-60 cursor-not-allowed':
                        isLockedByDependent(item.slug) &&
                        form.permissions.includes(item.slug),
                    }"
                  >
                    <div class="pt-0.5">
                      <div
                        class="mr-3 flex items-center justify-center w-4 h-4 rounded-md border transition-all duration-200 group-hover:border-primary/50"
                        :class="
                          form.permissions.includes(item.slug)
                            ? 'bg-primary border-primary text-primary-foreground shadow-sm shadow-primary/20'
                            : 'border-border/80 bg-transparent text-transparent'
                        "
                      >
                        <Check
                          v-if="form.permissions.includes(item.slug)"
                          :size="12"
                          stroke-width="3"
                        />
                      </div>
                    </div>
                    <input
                      type="checkbox"
                      class="sr-only"
                      :disabled="!canEdit"
                      :checked="form.permissions.includes(item.slug)"
                      @change="togglePermission(item.slug)"
                    />
                    <div class="flex-1">
                      <div class="flex items-center gap-2 flex-wrap">
                        <p
                          class="text-xs font-semibold text-foreground group-hover:text-primary transition-colors duration-200"
                        >
                          {{ item.displayName }}
                        </p>
                      </div>
                      <p
                        v-if="item.description"
                        class="text-[11px] text-muted-foreground/80 mt-0.5 leading-relaxed"
                      >
                        {{ item.description }}
                      </p>
                      <!-- Dependency Details -->
                      <div
                        v-if="
                          form.permissions.includes(item.slug) &&
                          (getDependencyInfo(item.slug).directDeps.length > 0 ||
                           getDependencyInfo(item.slug).orGroups.length > 0)
                        "
                        class="mt-1.5 flex flex-wrap gap-1"
                      >
                        <!-- AND dependencies -->
                        <template v-for="dep in getDependencyInfo(item.slug).directDeps.filter(d => !getDependencyInfo(item.slug).orGroups.some(g => g.options.includes(d)))" :key="'and-' + dep">
                          <span class="text-[10px] text-muted-foreground">Requires:</span>
                          <span class="text-[10px] font-medium text-amber-600/80 dark:text-amber-400/80">
                            {{ getPermissionName(dep) }}
                          </span>
                        </template>
                        <!-- OR group dependencies -->
                        <template v-for="(orGroup, gi) in getDependencyInfo(item.slug).orGroups" :key="'or-' + orGroup.groupKey">
                          <span class="text-[10px] text-muted-foreground">{{ gi === 0 && getDependencyInfo(item.slug).directDeps.filter(d => !orGroup.options.includes(d)).length === 0 ? 'Requires:' : '' }}</span>
                          <template v-for="(opt, oi) in orGroup.options" :key="opt">
                            <span
                              class="text-[10px] font-medium"
                              :class="form.permissions.includes(opt)
                                ? 'text-emerald-600/80 dark:text-emerald-400/80'
                                : 'text-amber-600/80 dark:text-amber-400/80'"
                            >
                              {{ getPermissionName(opt) }}
                            </span>
                            <span
                              v-if="oi < orGroup.options.length - 1"
                              class="text-[10px] text-muted-foreground/60 italic"
                            >or</span>
                          </template>
                        </template>
                      </div>
                    </div>
                  </label>
                </div>
              </div>

              <div
                v-if="filteredGroups.length === 0"
                class="py-20 flex flex-col items-center justify-center text-muted-foreground"
              >
                <Search
                  class="text-muted-foreground/30 mb-4"
                  :size="48"
                  stroke-width="1.5"
                />
                <p class="font-medium text-foreground">No permissions found</p>
                <p class="text-sm mt-1">Try adjusting your search query.</p>
              </div>
            </div>
          </div>
        </template>

        <div
          v-else
          class="flex-1 flex flex-col items-center justify-center text-muted-foreground bg-gradient-to-br from-background to-muted/20"
        >
          <div
            class="w-24 h-24 rounded-full bg-muted/30 flex items-center justify-center mb-6 shadow-inner border border-border/50"
          >
            <Shield
              class="text-muted-foreground/40"
              :size="40"
              stroke-width="1.5"
            />
          </div>
          <p class="text-lg font-semibold text-foreground tracking-tight">
            No Role Selected
          </p>
          <p class="text-sm mt-2 max-w-xs text-center text-muted-foreground/80">
            Select a role from the sidebar to manage its system permissions and
            capabilities.
          </p>
        </div>
      </main>
    </div>
    <!-- Unsaved Changes Modal -->
    <AppConfirmDialog
      v-model:open="showUnsavedChangesModal"
      title="Unsaved Changes"
      description="You have unsaved changes. Are you sure you want to leave?"
      confirm-label="Leave"
      cancel-label="Stay"
      tone="default"
      @confirm="confirmLeave"
      @cancel="cancelLeave"
    />
    <AppConfirmDialog
      v-model:open="saveModalOpen"
      title="Confirm Changes"
      confirm-label="Save Changes"
      cancel-label="Cancel"
      @confirm="save"
      @cancel="saveModalOpen = false"
    >
      <template #description>
        <div class="space-y-4">
          <p>Please review your changes before saving.</p>

          <div v-if="permissionsToAdd.length > 0">
            <h4 class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 mb-1">Added Permissions ({{ permissionsToAdd.length }})</h4>
            <ul class="list-disc pl-5 text-sm text-foreground space-y-0.5">
              <li v-for="slug in permissionsToAdd" :key="slug">
                {{ getPermissionName(slug) }}
              </li>
            </ul>
          </div>

          <div v-if="permissionsToRemove.length > 0">
            <h4 class="text-sm font-semibold text-red-600 dark:text-red-400 mb-1">Removed Permissions ({{ permissionsToRemove.length }})</h4>
            <ul class="list-disc pl-5 text-sm text-foreground space-y-0.5">
              <li v-for="slug in permissionsToRemove" :key="slug">
                {{ getPermissionName(slug) }}
              </li>
            </ul>
          </div>
        </div>
      </template>
    </AppConfirmDialog>
    <AppConfirmDialog
      v-model:open="restoreDefaultsModalOpen"
      title="Restore Default Permissions"
      confirm-label="Restore Defaults"
      cancel-label="Cancel"
      @confirm="restoreDefaults"
      @cancel="restoreDefaultsModalOpen = false"
    >
      <template #description>
        <p>This will reset all permissions for <strong>{{ selectedRole?.name }}</strong> to the default configuration. Any custom changes will be lost.</p>
        <p class="mt-2 text-sm text-muted-foreground">You can still review the changes before saving.</p>
      </template>
    </AppConfirmDialog>
    <AppConfirmDialog
      v-model:open="cloneConfirmOpen"
      title="Clone Role"
      confirm-label="Clone Role"
      cancel-label="Cancel"
      @confirm="cloneRole"
      @cancel="cloneConfirmOpen = false"
    >
      <template #description>
        <p>Create a new role copying all permissions from <strong>{{ selectedRole?.name }}</strong>. The new role will have no users assigned.</p>
      </template>
    </AppConfirmDialog>
    <AppConfirmDialog
      v-model:open="deleteConfirmOpen"
      title="Delete Role"
      confirm-label="Delete Role"
      cancel-label="Cancel"
      tone="destructive"
      @confirm="deleteRole"
      @cancel="deleteConfirmOpen = false"
    >
      <template #description>
        <p>
          Permanently delete <strong>{{ selectedRole?.name }}</strong>? This
          cannot be undone.
        </p>
        <p class="mt-2 text-sm text-muted-foreground">
          Roles that still have users assigned cannot be deleted. Reassign or
          remove those users first.
        </p>
      </template>
    </AppConfirmDialog>

    <!-- Create Role Modal -->
    <Teleport to="body">
      <Transition name="rr-fade">
        <div
          v-if="createRoleOpen"
          class="fixed inset-0 z-[55] flex items-center justify-center px-4"
          role="dialog" aria-modal="true"
          @mousedown.self="closeCreateRole"
        >
          <div
            class="absolute inset-0 bg-foreground/40 backdrop-blur-sm motion-reduce:backdrop-blur-0"
            aria-hidden="true"
            @click="closeCreateRole"
          />
          <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="rr-title"
            class="relative w-full max-w-lg rounded-xl bg-card border border-border shadow-2xl flex flex-col max-h-[90vh]"
          >
            <header class="px-6 pt-6 pb-3 border-b border-border shrink-0">
              <h2 id="rr-title" class="text-lg font-semibold text-foreground">Create New Role</h2>
              <p class="mt-1 text-xs text-muted-foreground text-pretty">
                Define a new role. Permissions can be assigned after creation.
              </p>
            </header>

            <form class="px-6 py-4 space-y-4 overflow-y-auto custom-scrollbar flex-1" @submit.prevent="createRole">
              <div v-if="createRoleError" class="error-strip" role="alert">
                <AlertCircle :size="16" />
                <span>{{ createRoleError }}</span>
              </div>


              <div class="form-field">
                <label for="rr-display" class="form-label">Role Name <span class="text-red-500">*</span></label>
                <input
                  id="rr-display"
                  v-model.trim="newRole.display_name"
                  type="text"
                  class="input"
                  placeholder="e.g. Registrar Staff"
                  :disabled="creatingRole"
                  autocomplete="off"
                />
              </div>

              <div class="form-field">
                <label for="rr-desc" class="form-label">Description</label>
                <textarea
                  id="rr-desc"
                  v-model.trim="newRole.description"
                  class="textarea min-h-[90px]"
                  placeholder="What does this role do?"
                  :disabled="creatingRole"
                />
              </div>

              <div class="form-field">
                <label for="rr-profile" class="form-label">
                  {{ t('presentationProfiles.label') }}
                  <span class="text-red-500">*</span>
                </label>
                <select
                  id="rr-profile"
                  v-model="newRole.presentation_profile"
                  class="input"
                  :disabled="creatingRole"
                  required
                >
                  <option value="" disabled>
                    {{ t('presentationProfiles.selectPlaceholder') }}
                  </option>
                  <option
                    v-for="p in presentationProfiles"
                    :key="p.id"
                    :value="p.id"
                  >
                    {{ t(p.labelKey) }} — {{ t(p.descriptionKey) }}
                  </option>
                </select>
                <p class="mt-1 text-xs text-muted-foreground">
                  {{ t('presentationProfiles.hint') }}
                </p>
              </div>

              <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" class="btn btn-outline" :disabled="creatingRole" @click="closeCreateRole">
                  Cancel
                </button>
                <button type="submit" class="btn btn-primary min-w-[110px]" :disabled="creatingRole">
                  <Loader2 v-if="creatingRole" :size="16" class="animate-spin" aria-hidden="true" />
                  <template v-else>{{ creatingRole ? "" : "Create Role" }}</template>
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Edit Role Modal -->
    <Teleport to="body">
      <Transition name="rr-fade">
        <div
          v-if="editRoleOpen"
          class="fixed inset-0 z-[55] flex items-center justify-center px-4"
          role="dialog" aria-modal="true"
          @mousedown.self="closeEditRole"
        >
          <div
            class="absolute inset-0 bg-foreground/40 backdrop-blur-sm motion-reduce:backdrop-blur-0"
            aria-hidden="true"
            @click="closeEditRole"
          />
          <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="rr-edit-title"
            class="relative w-full max-w-lg rounded-xl bg-card border border-border shadow-2xl flex flex-col max-h-[90vh]"
          >
            <header class="px-6 pt-6 pb-3 border-b border-border shrink-0">
              <h2 id="rr-edit-title" class="text-lg font-semibold text-foreground">Edit Role Details</h2>
              <p class="mt-1 text-xs text-muted-foreground text-pretty">
                Update the display name and description. Permissions are managed
                in the main panel.
              </p>
            </header>

            <form class="px-6 py-4 space-y-4 overflow-y-auto custom-scrollbar flex-1" @submit.prevent="saveRoleMetadata">
              <div v-if="editRoleError" class="error-strip" role="alert">
                <AlertCircle :size="16" />
                <span>{{ editRoleError }}</span>
              </div>

              <div class="form-field">
                <label for="rr-edit-display" class="form-label">Display Name <span class="text-red-500">*</span></label>
                <input
                  id="rr-edit-display"
                  v-model.trim="form.name"
                  type="text"
                  class="input"
                  :disabled="isSelectedRoleBuiltIn || editingRole"
                  autocomplete="off"
                />
                <p v-if="isSelectedRoleBuiltIn" class="mt-1 text-xs text-muted-foreground">
                  Built-in roles cannot be renamed.
                </p>
              </div>

              <div class="form-field">
                <label for="rr-edit-desc" class="form-label">Description</label>
                <textarea
                  id="rr-edit-desc"
                  v-model.trim="form.description"
                  class="textarea min-h-[110px]"
                  placeholder="What does this role do?"
                  :disabled="editingRole"
                />
              </div>

              <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" class="btn btn-outline" :disabled="editingRole" @click="closeEditRole">
                  Cancel
                </button>
                <button type="submit" class="btn btn-primary min-w-[110px]" :disabled="editingRole">
                  <Loader2 v-if="editingRole" :size="16" class="animate-spin" aria-hidden="true" />
                  <template v-else>Save Details</template>
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

  </div>
</template>

<style scoped>
/* Custom scrollbar for a more premium look */
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: rgba(156, 163, 175, 0.2);
  border-radius: 20px;
}
.custom-scrollbar:hover::-webkit-scrollbar-thumb {
  background-color: rgba(156, 163, 175, 0.4);
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: rgba(255, 255, 255, 0.1);
}
.dark .custom-scrollbar:hover::-webkit-scrollbar-thumb {
  background-color: rgba(255, 255, 255, 0.2);
}
.rr-fade-enter-active,
.rr-fade-leave-active {
  transition: opacity 0.2s ease;
}
.rr-fade-enter-from,
.rr-fade-leave-to {
  opacity: 0;
}
</style>

<script setup>
import { computed, onMounted, reactive, ref, watch } from "vue";
import { onBeforeRouteLeave } from "vue-router";
import AppPageHeader from "@/components/AppPageHeader.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import TableActionMenu from "@/components/TableActionMenu.vue";
import {
  Plus,
  Search,
  Save,
  Key,
  ChevronRight,
  Check,
  Minus,
  Square,
  Shield,
  X,
  Link2,
  Info,
  CheckCheck,
  RotateCcw,
  Copy,
  AlertCircle,
  Loader2,
  Users,
  Pencil,
  Trash2,
} from "lucide-vue-next";
import { useSpotieRolesStore } from "@/stores/spotieRoles";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import {
  PRESENTATION_PROFILES,
  normalizeProfile,
  isBuiltInRole,
  profileById,
} from "@/modules/presentation/profiles";
import { apiErrorMessage, roleLabel } from "@/utils/format";

const rolesStore = useSpotieRolesStore();
const authStore = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();

const presentationProfiles = PRESENTATION_PROFILES;

const canCreate = computed(
  () => authStore.isSystemAdmin || authStore.hasPermission('roles.create'),
);
const canEdit = computed(
  () => authStore.isSystemAdmin || authStore.hasPermission('roles.edit'),
);
const canClone = computed(
  () => authStore.isSystemAdmin || authStore.hasPermission('roles.clone'),
);
const canDelete = computed(
  () => authStore.isSystemAdmin || authStore.hasPermission('roles.delete'),
);
const canRestore = computed(
  () => authStore.isSystemAdmin || authStore.hasPermission('roles.restore'),
);

const selectedRole = ref(null);
const saveError = ref(null);
const searchQuery = ref("");
const expandedGroups = reactive({});

const showUnsavedChangesModal = ref(false);
const pendingAction = ref(null);

const saveModalOpen = ref(false);
const permissionsToAdd = ref([]);
const permissionsToRemove = ref([]);

const form = reactive({
  id: null,
  name: "",
  description: "",
  permissions: [],
  presentationProfile: "client",
});

const initialPermissions = ref([]);

const hasChanges = computed(() => {
  if (!selectedRole.value) return false;
  if (form.presentationProfile !== normalizeProfile(selectedRole.value.presentation_profile)) {
    return true;
  }
  if (form.description !== (selectedRole.value.description || "")) return true;
  if (form.permissions.length !== initialPermissions.value.length) return true;

  const sortedForm = [...form.permissions].sort();
  const sortedInitial = [...initialPermissions.value].sort();

  for (let i = 0; i < sortedForm.length; i++) {
    if (sortedForm[i] !== sortedInitial[i]) return true;
  }
  return false;
});

const categoryLabels = {
  tickets: "Tickets",
  offices: "Offices",
  staff: "Staff",
  services: "Services",
  users: "Users",
  reports: "Reports",
  evaluations: "Evaluations",
  faq: "FAQ",
  schedules: "Schedules",
  arta: "ARTA",
  audit: "Audit",
  notifications: "Notifications",
  dashboard: "Dashboard",
  health: "Health",
  system: "System",
  profile: "Profile",
  settings: "Settings",
  help: "Help",
  permissions: "Permissions",
  other: "Other Features",
};

function formatName(str) {
  if (!str) return "";
  return str
    .replace(/_/g, " ")
    .replace(/-/g, " ")
    .replace(/\b\w/g, (l) => l.toUpperCase());
}

function getPermissionName(slug) {
  const perm = rolesStore.permissions.find(p => p.slug === slug);
  if (perm) {
    if (slug.startsWith("access_") && slug.endsWith("_page")) {
      return formatName(slug.replace("access_", "").replace("_page", ""));
    }
    return formatName(perm.name);
  }
  return formatName(slug.replace(/\./g, " "));
}

const groupedPermissions = computed(() => {
  const groups = new Map();

  for (const permission of rolesStore.permissions) {
    let key = permission.slug?.split(".")[0] || "other";
    let isPageAccess = false;

    if (
      permission.slug?.startsWith("access_") &&
      permission.slug?.endsWith("_page")
    ) {
      key = "pages";
      isPageAccess = true;
    }

    if (permission.slug?.startsWith("offices.schedule.")) {
      key = "schedules";
    } else if (permission.slug?.startsWith("office.staff.")) {
      key = "staff";
    } else if (permission.slug?.startsWith("office.services.")) {
      key = "services";
    } else if (
      permission.slug?.startsWith("audit.") ||
      permission.slug?.startsWith("system.logs.")
    ) {
      key = "reports";
    }

    if (!groups.has(key)) {
      groups.set(key, {
        key,
        label: categoryLabels[key] || formatName(key),
        items: [],
      });
    }

    const itemClone = { ...permission };
    itemClone.displayName = isPageAccess
      ? formatName(permission.slug.replace("access_", "").replace("_page", ""))
      : formatName(permission.name);

    groups.get(key).items.push(itemClone);
  }

  return Array.from(groups.values())
    .map((group) => ({
      ...group,
      items: [...group.items].sort((a, b) => a.slug.localeCompare(b.slug)),
    }))
    .sort((a, b) => a.label.localeCompare(b.label));
});

const filteredGroups = computed(() => {
  if (!searchQuery.value) return groupedPermissions.value;

  const query = searchQuery.value.toLowerCase();

  return groupedPermissions.value
    .map((group) => {
      // If group label matches, return all items
      if (group.label.toLowerCase().includes(query)) {
        return group;
      }
      // Otherwise filter items
      const filteredItems = group.items.filter(
        (item) =>
          item.displayName.toLowerCase().includes(query) ||
          item.slug.toLowerCase().includes(query) ||
          (item.description && item.description.toLowerCase().includes(query)),
      );

      if (filteredItems.length > 0) {
        return { ...group, items: filteredItems };
      }
      return null;
    })
    .filter(Boolean);
});

// Auto-expand all groups when searching
watch(searchQuery, (newVal) => {
  if (newVal) {
    filteredGroups.value.forEach((group) => {
      expandedGroups[group.key] = true;
    });
  }
});

const totalPermissionsCount = computed(() => rolesStore.permissions.length);
const selectedPermissionsCount = computed(() => form.permissions.length);

const dependencySummary = computed(() => {
  const autoAdded = [];
  const locked = [];

  for (const slug of form.permissions) {
    const deps = rolesStore.getDirectDependencies(slug);
    for (const dep of deps) {
      if (
        form.permissions.includes(dep) &&
        !initialPermissions.value.includes(dep)
      ) {
        autoAdded.push(dep);
      }
    }
    if (isLockedByDependent(slug)) {
      locked.push(slug);
    }
  }

  return { autoAdded: [...new Set(autoAdded)], locked: [...new Set(locked)] };
});

onMounted(async () => {
  await Promise.all([
    rolesStore.fetchRoles(),
    rolesStore.fetchPermissions(),
    rolesStore.fetchDependencies(),
  ]);

  // Default collapse all groups
  groupedPermissions.value.forEach((group) => {
    expandedGroups[group.key] = false;
  });

  if (rolesStore.roles.length > 0) {
    selectRole(rolesStore.roles[0]);
  }
});

function selectRole(role) {
  if (hasChanges.value && selectedRole.value?.id !== role.id) {
    pendingAction.value = () => doSelectRole(role);
    showUnsavedChangesModal.value = true;
    return;
  }
  doSelectRole(role);
}

function doSelectRole(role) {
  selectedRole.value = role;
  form.id = role.id;
  form.name = role.name;
  form.description = role.description || "";
  form.presentationProfile = normalizeProfile(role.presentation_profile);
  form.permissions = Array.isArray(role.permissions)
    ? role.permissions.map((p) => p.slug)
    : [];
  initialPermissions.value = [...form.permissions];
  saveError.value = null;
  searchQuery.value = "";
}

// Built-in roles ship with a predefined Presentation Profile and cannot be
// changed in the UI (the value is still persisted alongside the role).
const isSelectedRoleBuiltIn = computed(() =>
  isBuiltInRole(selectedRole.value?.slug),
);

const profileDescription = computed(() => {
  const meta = profileById(form.presentationProfile);
  if (!meta) return "";
  return `${t(meta.labelKey)} — ${t(meta.descriptionKey)}`;
});

function confirmLeave() {
  showUnsavedChangesModal.value = false;
  if (pendingAction.value) {
    pendingAction.value();
    pendingAction.value = null;
  }
}

function cancelLeave() {
  showUnsavedChangesModal.value = false;
  if (pendingAction.value && pendingAction.value.isRouteLeave) {
    pendingAction.value.next(false);
  }
  pendingAction.value = null;
}

onBeforeRouteLeave((to, from, next) => {
  if (hasChanges.value) {
    pendingAction.value = Object.assign(() => next(), { isRouteLeave: true, next });
    showUnsavedChangesModal.value = true;
  } else {
    next();
  }
});

function togglePermission(slug) {
  if (form.permissions.includes(slug)) {
    // ── Deselecting ─────────────────────────────────────────────
    // Remove the permission and cascade-deselect dependents whose
    // own dependencies are no longer satisfied.
    const toRemove = new Set([slug]);
    const queue = [slug];

    while (queue.length > 0) {
      const current = queue.shift();
      const dependents = rolesStore.getDirectDependents(current);

      for (const dep of dependents) {
        if (toRemove.has(dep) || !form.permissions.includes(dep)) continue;

        // Check if dep still has all its non-removed dependencies satisfied
        const directDeps = rolesStore.getDependencyDetails(dep);
        const stillSatisfied = directDeps.every((d) => {
          if (d.type === 'any' && d.group_key) {
            // OR group: at least one other member still selected?
            const otherMembers = directDeps
              .filter((x) => x.type === 'any' && x.group_key === d.group_key)
              .map((x) => x.depends_on)
              .filter((s) => s !== current && !toRemove.has(s));
            return otherMembers.some((s) => form.permissions.includes(s));
          }
          // AND dependency: must still be selected
          return !toRemove.has(d.depends_on) && form.permissions.includes(d.depends_on);
        });

        if (!stillSatisfied) {
          toRemove.add(dep);
          queue.push(dep);
        }
      }
    }

    form.permissions = form.permissions.filter((p) => !toRemove.has(p));
  } else {
    // ── Selecting ───────────────────────────────────────────────
    // Auto-add AND dependencies (all required).
    // For OR groups: add the first unsatisfied option only.
    const resolved = new Set(form.permissions);
    const queue = [slug];

    resolved.add(slug);

    while (queue.length > 0) {
      const current = queue.shift();
      const details = rolesStore.getDependencyDetails(current);

      // Group by (type, group_key)
      const andDeps = [];
      const orGroupMap = {};

      for (const d of details) {
        if (d.type === 'any' && d.group_key) {
          if (!orGroupMap[d.group_key]) orGroupMap[d.group_key] = [];
          orGroupMap[d.group_key].push(d.depends_on);
        } else {
          andDeps.push(d.depends_on);
        }
      }

      // Add all AND deps
      for (const dep of andDeps) {
        if (!resolved.has(dep)) {
          resolved.add(dep);
          queue.push(dep);
        }
      }

      // For each OR group: if none selected, add first option
      for (const options of Object.values(orGroupMap)) {
        const satisfied = options.some((opt) => resolved.has(opt));
        if (!satisfied && options.length > 0) {
          const toAdd = options[0];
          if (!resolved.has(toAdd)) {
            resolved.add(toAdd);
            queue.push(toAdd);
          }
        }
      }
    }

    for (const perm of resolved) {
      if (!form.permissions.includes(perm)) {
        form.permissions.push(perm);
      }
    }
  }
}

function getDependencyInfo(slug) {
  const directDeps = rolesStore.getDirectDependencies(slug);
  const directDependents = rolesStore.getDirectDependents(slug);

  // OR groups for this permission
  const details = rolesStore.getDependencyDetails(slug);
  const orGroupMap = {};
  for (const d of details) {
    if (d.type === 'any' && d.group_key) {
      if (!orGroupMap[d.group_key]) orGroupMap[d.group_key] = [];
      orGroupMap[d.group_key].push(d.depends_on);
    }
  }
  const orGroups = Object.entries(orGroupMap).map(([groupKey, options]) => ({
    groupKey,
    options,
    satisfied: options.some((opt) => form.permissions.includes(opt)),
  }));

  return { directDeps, directDependents, orGroups };
}

function isLockedByDependent(slug) {
  if (!form.permissions.includes(slug)) return false;

  // Check all permissions that depend on this slug
  const dependents = rolesStore.getDirectDependents(slug);
  for (const dep of dependents) {
    if (!form.permissions.includes(dep)) continue;

    const details = rolesStore.getDependencyDetails(dep);

    // Check if this slug is the ONLY satisfied dependency of any dependent
    for (const d of details) {
      if (d.type === 'any' && d.group_key) {
        // OR group: locked if this is the only satisfied option
        const groupOptions = details
          .filter((x) => x.type === 'any' && x.group_key === d.group_key)
          .map((x) => x.depends_on);
        const otherSatisfied = groupOptions.filter(
          (opt) => opt !== slug && form.permissions.includes(opt),
        );
        if (otherSatisfied.length === 0) return true;
      } else {
        // AND dependency: always locked
        if (d.depends_on === slug) return true;
      }
    }
  }

  return false;
}

function isAutoAddedDep(slug) {
  if (initialPermissions.value.includes(slug)) return false;
  if (!form.permissions.includes(slug)) return false;

  // This permission was auto-added if it satisfies at least one dependency
  // of a currently selected permission.
  const dependents = rolesStore.getDirectDependents(slug);
  for (const dep of dependents) {
    if (!form.permissions.includes(dep)) continue;
    const details = rolesStore.getDependencyDetails(dep);
    for (const d of details) {
      if (d.depends_on === slug) {
        if (d.type === 'any' && d.group_key) {
          // OR group: auto-added if no other member was already selected
          // at the time this was added (i.e., not in initial permissions)
          const groupOptions = details
            .filter((x) => x.type === 'any' && x.group_key === d.group_key)
            .map((x) => x.depends_on);
          const othersOriginallySelected = groupOptions.filter(
            (opt) => opt !== slug && initialPermissions.value.includes(opt),
          );
          if (othersOriginallySelected.length === 0) return true;
        } else {
          // AND dependency: always auto-added
          return true;
        }
      }
    }
  }
  return false;
}

function toggleGroupExpand(key) {
  expandedGroups[key] = !expandedGroups[key];
}

function getGroupSelectedCount(group) {
  return group.items.filter((item) => form.permissions.includes(item.slug))
    .length;
}

function isGroupAllSelected(group) {
  return (
    getGroupSelectedCount(group) === group.items.length &&
    group.items.length > 0
  );
}

function isGroupSomeSelected(group) {
  const count = getGroupSelectedCount(group);
  return count > 0 && count < group.items.length;
}

function toggleGroupSelect(group) {
  const allSelected = isGroupAllSelected(group);
  const slugs = group.items.map((item) => item.slug);

  if (allSelected) {
    // Deselecting group: cascade-deselect dependents
    const toRemove = new Set(slugs);
    const queue = [...slugs];

    while (queue.length > 0) {
      const current = queue.shift();
      const dependents = rolesStore.getDirectDependents(current);

      for (const dep of dependents) {
        if (toRemove.has(dep) || !form.permissions.includes(dep)) continue;

        const details = rolesStore.getDependencyDetails(dep);
        const stillSatisfied = details.every((d) => {
          if (d.type === 'any' && d.group_key) {
            const otherMembers = details
              .filter((x) => x.type === 'any' && x.group_key === d.group_key)
              .map((x) => x.depends_on)
              .filter((s) => s !== current && !toRemove.has(s));
            return otherMembers.some((s) => form.permissions.includes(s));
          }
          return !toRemove.has(d.depends_on) && form.permissions.includes(d.depends_on);
        });

        if (!stillSatisfied) {
          toRemove.add(dep);
          queue.push(dep);
        }
      }
    }

    form.permissions = form.permissions.filter((p) => !toRemove.has(p));
  } else {
    // Selecting group: add each permission with OR-aware resolution
    const resolved = new Set(form.permissions);

    for (const slug of slugs) {
      if (resolved.has(slug)) continue;
      resolved.add(slug);

      const queue = [slug];
      while (queue.length > 0) {
        const current = queue.shift();
        const details = rolesStore.getDependencyDetails(current);

        const andDeps = [];
        const orGroupMap = {};

        for (const d of details) {
          if (d.type === 'any' && d.group_key) {
            if (!orGroupMap[d.group_key]) orGroupMap[d.group_key] = [];
            orGroupMap[d.group_key].push(d.depends_on);
          } else {
            andDeps.push(d.depends_on);
          }
        }

        for (const dep of andDeps) {
          if (!resolved.has(dep)) {
            resolved.add(dep);
            queue.push(dep);
          }
        }

        for (const options of Object.values(orGroupMap)) {
          const satisfied = options.some((opt) => resolved.has(opt));
          if (!satisfied && options.length > 0) {
            const toAdd = options[0];
            if (!resolved.has(toAdd)) {
              resolved.add(toAdd);
              queue.push(toAdd);
            }
          }
        }
      }
    }

    for (const perm of resolved) {
      if (!form.permissions.includes(perm)) {
        form.permissions.push(perm);
      }
    }
  }
}

function openSaveConfirm() {
  permissionsToAdd.value = form.permissions.filter(p => !initialPermissions.value.includes(p));
  permissionsToRemove.value = initialPermissions.value.filter(p => !form.permissions.includes(p));
  saveModalOpen.value = true;
}

function selectAllPermissions() {
  const allSlugs = rolesStore.permissions.map(p => p.slug);
  const resolved = new Set(allSlugs);

  // Resolve dependencies for all permissions
  for (const slug of allSlugs) {
    const queue = [slug];
    while (queue.length > 0) {
      const current = queue.shift();
      const details = rolesStore.getDependencyDetails(current);

      for (const d of details) {
        if (!resolved.has(d.depends_on)) {
          resolved.add(d.depends_on);
          queue.push(d.depends_on);
        }
      }
    }
  }

  form.permissions = [...resolved];
}

const restoreDefaultsModalOpen = ref(false);

function openRestoreDefaultsConfirm() {
  restoreDefaultsModalOpen.value = true;
}

const cloneConfirmOpen = ref(false);

function openCloneConfirm() {
  if (hasChanges.value) {
    pendingAction.value = openCloneConfirm;
    showUnsavedChangesModal.value = true;
    return;
  }
  cloneConfirmOpen.value = true;
}

async function cloneRole() {
  cloneConfirmOpen.value = false;
  saveError.value = null;
  const sourceRole = selectedRole.value;
  try {
    const freshRole = await rolesStore.cloneRole(form.id);
    ui.toastSuccess(`Role "${freshRole.name}" created from "${sourceRole?.name}"`);
    await authStore.fetchMe();
    await rolesStore.fetchRoles();
    const newRole = rolesStore.roles.find((r) => r.id === freshRole.id);
    if (newRole) {
      doSelectRole(newRole);
    }
  } catch (err) {
    saveError.value = apiErrorMessage(err, "Failed to clone role");
    ui.toastError(saveError.value);
  }
}

const createRoleOpen = ref(false);
const creatingRole = ref(false);
const createRoleError = ref("");
const newRole = reactive({
  display_name: "",
  description: "",
  presentation_profile: "",
});

function openCreateRole() {
  createRoleError.value = "";
  newRole.display_name = "";
  newRole.description = "";
  newRole.presentation_profile = "";
  createRoleOpen.value = true;
}

function closeCreateRole() {
  if (creatingRole.value) return;
  createRoleOpen.value = false;
}

async function createRole() {
  createRoleError.value = "";
  if (!newRole.display_name.trim()) {
    createRoleError.value = "Role name is required.";
    return;
  }
  if (!newRole.presentation_profile) {
    createRoleError.value = "A presentation profile is required.";
    return;
  }
  creatingRole.value = true;
  try {
    const freshRole = await rolesStore.createRole({
      name: newRole.display_name.trim(),
      display_name: newRole.display_name.trim(),
      description: newRole.description || null,
      presentation_profile: newRole.presentation_profile.toUpperCase(),
    });
    ui.toastSuccess(`Role "${freshRole.name}" created`);
    createRoleOpen.value = false;
    await authStore.fetchMe();
    const created = rolesStore.roles.find((r) => r.id === freshRole.id);
    if (created) {
      doSelectRole(created);
    }
  } catch (err) {
    createRoleError.value = apiErrorMessage(err, "Failed to create role");
  } finally {
    creatingRole.value = false;
  }
}

async function restoreDefaults() {
  restoreDefaultsModalOpen.value = false;
  saveError.value = null;
  try {
    const freshRole = await rolesStore.restoreDefaults(form.id);
    ui.toastSuccess("Permissions restored to defaults");
    initialPermissions.value = Array.isArray(freshRole.permissions)
      ? freshRole.permissions.map(p => p.slug)
      : [];
    form.permissions = [...initialPermissions.value];

    await authStore.fetchMe();
  } catch (err) {
    saveError.value = rolesStore.error || "Failed to restore defaults";
    ui.toastError(saveError.value);
  }
}

async function save() {
  saveModalOpen.value = false;
  saveError.value = null;
  try {
    await rolesStore.updateRole(form.id, {
      name: form.name,
      description: form.description || null,
      presentation_profile: form.presentationProfile.toUpperCase(),
      permissions: form.permissions,
    });

    ui.toastSuccess("Role permissions updated successfully");
    initialPermissions.value = [...form.permissions];

    // Fetch fresh data
    await rolesStore.fetchRoles();
    await authStore.fetchMe();

    // Re-select role with fresh server data so form.permissions & initialPermissions match
    const freshRole = rolesStore.roles.find((r) => r.id === form.id);
    if (freshRole) {
      selectRole(freshRole);
    }
  } catch (err) {
    saveError.value = rolesStore.error || "Failed to save role";
    ui.toastError(saveError.value);
  }
}

const editRoleOpen = ref(false);
const editingRole = ref(false);
const editRoleError = ref("");

function openEditRole() {
  editRoleError.value = "";
  editRoleOpen.value = true;
}

function closeEditRole() {
  if (editingRole.value) return;
  editRoleOpen.value = false;
}

async function saveRoleMetadata() {
  editRoleError.value = "";
  if (!form.name.trim()) {
    editRoleError.value = "Display name is required.";
    return;
  }
  editingRole.value = true;
  try {
    await rolesStore.updateRole(form.id, {
      name: form.name,
      description: form.description || null,
      presentation_profile: form.presentationProfile.toUpperCase(),
      permissions: form.permissions,
    });
    ui.toastSuccess("Role details updated");
    editRoleOpen.value = false;
    await rolesStore.fetchRoles();
    await authStore.fetchMe();
    const freshRole = rolesStore.roles.find((r) => r.id === form.id);
    if (freshRole) {
      doSelectRole(freshRole);
    }
  } catch (err) {
    editRoleError.value = rolesStore.error || "Failed to update role";
  } finally {
    editingRole.value = false;
  }
}

const deleteConfirmOpen = ref(false);
const deletingRole = ref(false);

function openDeleteConfirm() {
  if (hasChanges.value) {
    pendingAction.value = openDeleteConfirm;
    showUnsavedChangesModal.value = true;
    return;
  }
  deleteConfirmOpen.value = true;
}

async function deleteRole() {
  deleteConfirmOpen.value = false;
  deletingRole.value = true;
  const removedSlug = selectedRole.value?.slug;
  try {
    await rolesStore.deleteRole(form.id);
    ui.toastSuccess(`Role "${removedSlug}" deleted`);
    await authStore.fetchMe();
    selectedRole.value = null;
    if (rolesStore.roles.length > 0) {
      selectRole(rolesStore.roles[0]);
    }
  } catch (err) {
    saveError.value = rolesStore.error || "Failed to delete role";
    ui.toastError(saveError.value);
  } finally {
    deletingRole.value = false;
  }
}
</script>

<style scoped>
@reference "@/styles/app.css";

/* Force the three-dots icon to white when sitting on the primary-colored selected role */
.role-action-menu-on-primary :deep(button[aria-label="Actions"]) {
  @apply text-white hover:text-white/80 hover:bg-white/15;
}
</style>
