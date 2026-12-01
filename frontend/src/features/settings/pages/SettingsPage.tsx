import { zodResolver } from '@hookform/resolvers/zod'
import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { apiErrorMessage } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { useTheme } from '@/components/theme/useTheme'
import { useAuth } from '@/features/auth/useAuth'
import { createOrganizationSchema, type CreateOrganizationFormValues } from '@/features/organizations/schemas'
import { useUpdateOrganization } from '@/features/organizations/mutations'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { roleAtLeast } from '@/types/api'

function AccountTab() {
  const { user } = useAuth()

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Account</CardTitle>
        <CardDescription>Your account information.</CardDescription>
      </CardHeader>
      <CardContent className="space-y-3 text-sm">
        <div>
          <p className="text-xs text-muted-foreground">Name</p>
          <p>{user?.name}</p>
        </div>
        <div>
          <p className="text-xs text-muted-foreground">Email</p>
          <p>{user?.email}</p>
        </div>
        <div>
          <p className="text-xs text-muted-foreground">Email verified</p>
          <p>{user?.email_verified_at ? 'Yes' : 'No'}</p>
        </div>
      </CardContent>
    </Card>
  )
}

function OrganizationTab() {
  const { activeOrganization } = useActiveOrganization()
  const canManage = roleAtLeast(activeOrganization?.my_role, 'admin')
  const updateOrganization = useUpdateOrganization(activeOrganization?.id ?? 0)

  const form = useForm<CreateOrganizationFormValues>({
    resolver: zodResolver(createOrganizationSchema),
    defaultValues: { name: '' },
  })

  useEffect(() => {
    if (activeOrganization) form.reset({ name: activeOrganization.name })
  }, [activeOrganization, form])

  const onSubmit = form.handleSubmit((values) => updateOrganization.mutate(values))

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Organization</CardTitle>
        <CardDescription>Your role: {activeOrganization?.my_role?.replace('_', ' ')}</CardDescription>
      </CardHeader>
      <CardContent>
        <Form {...form}>
          <form onSubmit={onSubmit} className="space-y-4">
            {updateOrganization.isError && (
              <Alert variant="destructive">
                <AlertDescription>{apiErrorMessage(updateOrganization.error)}</AlertDescription>
              </Alert>
            )}
            <FormField
              control={form.control}
              name="name"
              render={({ field }) => (
                <FormItem>
                  <FormLabel>Organization name</FormLabel>
                  <FormControl>
                    <Input {...field} disabled={!canManage} />
                  </FormControl>
                  <FormMessage />
                </FormItem>
              )}
            />
            {canManage && (
              <Button type="submit" disabled={updateOrganization.isPending}>
                {updateOrganization.isPending ? 'Saving…' : 'Save'}
              </Button>
            )}
          </form>
        </Form>
      </CardContent>
    </Card>
  )
}

function AppearanceTab() {
  const { theme, setTheme } = useTheme()

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Appearance</CardTitle>
        <CardDescription>Choose how DevFlow looks on this device.</CardDescription>
      </CardHeader>
      <CardContent className="flex gap-2">
        {(['light', 'dark', 'system'] as const).map((option) => (
          <Button key={option} variant={theme === option ? 'default' : 'outline'} onClick={() => setTheme(option)} className="capitalize">
            {option}
          </Button>
        ))}
      </CardContent>
    </Card>
  )
}

export function SettingsPage() {
  return (
    <div className="max-w-2xl space-y-6">
      <h1 className="text-xl font-semibold">Settings</h1>
      <Tabs defaultValue="account">
        <TabsList>
          <TabsTrigger value="account">Account</TabsTrigger>
          <TabsTrigger value="organization">Organization</TabsTrigger>
          <TabsTrigger value="appearance">Appearance</TabsTrigger>
        </TabsList>
        <TabsContent value="account">
          <AccountTab />
        </TabsContent>
        <TabsContent value="organization">
          <OrganizationTab />
        </TabsContent>
        <TabsContent value="appearance">
          <AppearanceTab />
        </TabsContent>
      </Tabs>
    </div>
  )
}
