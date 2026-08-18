import type { App, Directive } from 'vue'
import { useUserStore } from '@/stores/user'

const permission: Directive = {
  mounted(el, binding) {
    const code = binding.value as string | undefined
    const store = useUserStore()
    if (code && !store.hasPermission(code)) {
      el.parentNode?.removeChild(el)
    }
  },
}

export function setupPermissionDirective(app: App) {
  app.directive('permission', permission)
}
