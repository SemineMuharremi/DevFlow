import { zodResolver } from '@hookform/resolvers/zod'
import { Trash2 } from 'lucide-react'
import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { useNavigate, useParams } from 'react-router-dom'
import { apiErrorMessage } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import { Textarea } from '@/components/ui/textarea'
import { roleAtLeast } from '@/types/api'
import { useOrganizationMembers } from '@/features/organizations/hooks'
import { useActiveOrganization } from '@/features/organizations/useActiveOrganization'
import { useAddProjectMember, useDeleteProject, useRemoveProjectMember, useUpdateProject } from '../mutations'
import { useProject, useProjectMembers } from '../hooks'
import { updateProjectSchema, type UpdateProjectFormValues } from '../schemas'

export function ProjectSettingsPage() {
  const { projectId } = useParams()
  const id = Number(projectId)
  const navigate = useNavigate()
  const { activeOrganization } = useActiveOrganization()

  const { data: project } = useProject(id)
  const { data: members } = useProjectMembers(id)
  const { data: orgMembers } = useOrganizationMembers(activeOrganization?.id ?? null)

  const updateProject = useUpdateProject(id)
  const deleteProject = useDeleteProject()
  const addMember = useAddProjectMember(id)
  const removeMember = useRemoveProjectMember(id)

  const canManage = roleAtLeast(activeOrganization?.my_role, 'project_manager')
  const canDelete = roleAtLeast(activeOrganization?.my_role, 'admin')

  const form = useForm<UpdateProjectFormValues>({
    resolver: zodResolver(updateProjectSchema),
    defaultValues: { name: '', description: '', is_restricted: false },
  })

  useEffect(() => {
    if (project) {
      form.reset({ name: project.name, description: project.description ?? '', is_restricted: project.is_restricted })
    }
  }, [project, form])

  const onSubmit = form.handleSubmit((values) => {
    updateProject.mutate(values)
  })

  const availableToAdd = orgMembers?.filter((om) => !members?.some((pm) => pm.id === om.user.id)) ?? []

  return (
    <div className="max-w-2xl space-y-6">
      <Card>
        <CardHeader>
          <CardTitle>Project details</CardTitle>
        </CardHeader>
        <CardContent>
          <Form {...form}>
            <form onSubmit={onSubmit} className="space-y-4">
              {updateProject.isError && (
                <Alert variant="destructive">
                  <AlertDescription>{apiErrorMessage(updateProject.error)}</AlertDescription>
                </Alert>
              )}
              <FormField
                control={form.control}
                name="name"
                render={({ field }) => (
                  <FormItem>
                    <FormLabel>Name</FormLabel>
                    <FormControl>
                      <Input {...field} disabled={!canManage} />
                    </FormControl>
                    <FormMessage />
                  </FormItem>
                )}
              />
              <FormField
                control={form.control}
                name="description"
                render={({ field }) => (
                  <FormItem>
                    <FormLabel>Description</FormLabel>
                    <FormControl>
                      <Textarea rows={3} {...field} disabled={!canManage} />
                    </FormControl>
                    <FormMessage />
                  </FormItem>
                )}
              />
              <FormField
                control={form.control}
                name="is_restricted"
                render={({ field }) => (
                  <FormItem className="flex items-center justify-between rounded-md border p-3">
                    <div>
                      <FormLabel>Restricted project</FormLabel>
                      <p className="text-xs text-muted-foreground">Only explicit members can view this project.</p>
                    </div>
                    <FormControl>
                      <Switch checked={field.value} onCheckedChange={field.onChange} disabled={!canManage} />
                    </FormControl>
                  </FormItem>
                )}
              />
              {canManage && (
                <Button type="submit" disabled={updateProject.isPending}>
                  {updateProject.isPending ? 'Saving…' : 'Save changes'}
                </Button>
              )}
            </form>
          </Form>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Members</CardTitle>
          <CardDescription>Only project members can view a restricted project.</CardDescription>
        </CardHeader>
        <CardContent className="space-y-3">
          {members?.map((member) => (
            <div key={member.id} className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Avatar className="size-7">
                  <AvatarFallback>{member.name[0]}</AvatarFallback>
                </Avatar>
                <div className="text-sm">
                  <p className="font-medium">{member.name}</p>
                  <p className="text-xs text-muted-foreground">{member.email}</p>
                </div>
              </div>
              {canManage && (
                <Button variant="ghost" size="icon" onClick={() => removeMember.mutate(member.id)}>
                  <Trash2 className="size-4 text-muted-foreground" />
                </Button>
              )}
            </div>
          ))}

          {canManage && availableToAdd.length > 0 && (
            <Select onValueChange={(value) => addMember.mutate(Number(value))}>
              <SelectTrigger>
                <SelectValue placeholder="Add a member…" />
              </SelectTrigger>
              <SelectContent>
                {availableToAdd.map((om) => (
                  <SelectItem key={om.user.id} value={String(om.user.id)}>
                    {om.user.name}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          )}
        </CardContent>
      </Card>

      {canDelete && (
        <Card className="border-destructive/30">
          <CardHeader>
            <CardTitle className="text-destructive">Danger zone</CardTitle>
            <CardDescription>Archiving a project soft-deletes it — it can be recovered by an administrator.</CardDescription>
          </CardHeader>
          <CardContent>
            <Button
              variant="destructive"
              onClick={() => {
                if (confirm(`Archive "${project?.name}"? This can be undone by an administrator.`)) {
                  deleteProject.mutate(id, { onSuccess: () => navigate('/projects') })
                }
              }}
            >
              Archive project
            </Button>
          </CardContent>
        </Card>
      )}
    </div>
  )
}
