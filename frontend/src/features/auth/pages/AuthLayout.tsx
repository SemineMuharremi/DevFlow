import type { ReactNode } from 'react'

export function AuthLayout({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
  return (
    <div className="flex min-h-screen items-center justify-center bg-muted/40 p-4">
      <div className="w-full max-w-sm">
        <div className="mb-6 text-center">
          <h1 className="text-2xl font-semibold tracking-tight">DevFlow</h1>
          <p className="mt-1 text-sm text-muted-foreground">{description ?? title}</p>
        </div>
        {children}
      </div>
    </div>
  )
}
