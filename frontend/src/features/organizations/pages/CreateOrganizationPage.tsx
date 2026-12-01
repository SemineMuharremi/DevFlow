import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { useNavigate } from 'react-router-dom'
import { apiErrorMessage, setActiveOrganizationId } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { ThemeToggle } from '@/components/theme/ThemeToggle'
import { useLogout } from '@/features/auth/mutations'
import { useCreateOrganization } from '../mutations'
import { createOrganizationSchema, type CreateOrganizationFormValues } from '../schemas'

export function CreateOrganizationPage() {
  const navigate = useNavigate()
  const createOrganization = useCreateOrganization()
  const logout = useLogout()

  const form = useForm<CreateOrganizationFormValues>({
    resolver: zodResolver(createOrganizationSchema),
    defaultValues: { name: '' },
  })

  const onSubmit = form.handleSubmit((values) => {
    createOrganization.mutate(values, {
      onSuccess: (organization) => {
        setActiveOrganizationId(organization.id)
        navigate('/', { replace: true })
      },
    })
  })

  return (
    <div className="flex min-h-screen items-center justify-center bg-muted/40 p-4">
      <div className="absolute top-4 right-4 flex items-center gap-2">
        <ThemeToggle />
        <Button variant="ghost" size="sm" onClick={() => logout.mutate()}>
          Sign out
        </Button>
      </div>
      <Card className="w-full max-w-md">
        <CardHeader>
          <CardTitle>Create an organization</CardTitle>
          <CardDescription>Organizations group your projects, teammates, and settings. You'll become its Owner.</CardDescription>
        </CardHeader>
        <CardContent>
          <Form {...form}>
            <form onSubmit={onSubmit} className="space-y-4">
              {createOrganization.isError && (
                <Alert variant="destructive">
                  <AlertDescription>{apiErrorMessage(createOrganization.error)}</AlertDescription>
                </Alert>
              )}

              <FormField
                control={form.control}
                name="name"
                render={({ field }) => (
                  <FormItem>
                    <FormLabel>Organization name</FormLabel>
                    <FormControl>
                      <Input placeholder="Acme Inc" autoFocus {...field} />
                    </FormControl>
                    <FormMessage />
                  </FormItem>
                )}
              />

              <Button type="submit" className="w-full" disabled={createOrganization.isPending}>
                {createOrganization.isPending ? 'Creating…' : 'Create organization'}
              </Button>
            </form>
          </Form>
        </CardContent>
      </Card>
    </div>
  )
}
