import { zodResolver } from '@hookform/resolvers/zod'
import { Trash2 } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { apiErrorMessage } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Form, FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { roleAtLeast } from '@/types/api'
import { useOrganizationInvitations, useOrganizationMembers } from '../hooks'
import {
  useInviteMember,
  useRemoveMember,
  useRevokeInvitation,
  useUpdateMemberRole,
} from '../mutations'
import { inviteMemberSchema, type InviteMemberFormValues } from '../schemas'
import { useActiveOrganization } from '../useActiveOrganization'

const ROLES = ['admin', 'project_manager', 'developer', 'viewer'] as const

export function OrganizationMembersPage() {
  const { activeOrganization } = useActiveOrganization()
  const organizationId = activeOrganization?.id ?? null

  const { data: members, isLoading: membersLoading } = useOrganizationMembers(organizationId)
  const { data: invitations } = useOrganizationInvitations(organizationId)

  const updateRole = useUpdateMemberRole(organizationId ?? 0)
  const removeMember = useRemoveMember(organizationId ?? 0)
  const inviteMember = useInviteMember(organizationId ?? 0)
  const revokeInvitation = useRevokeInvitation(organizationId ?? 0)

  const canManage = roleAtLeast(activeOrganization?.my_role, 'admin')

  const form = useForm<InviteMemberFormValues>({
    resolver: zodResolver(inviteMemberSchema),
    defaultValues: { email: '', role: 'developer' },
  })

  const onInvite = form.handleSubmit((values) => {
    inviteMember.mutate(values, { onSuccess: () => form.reset() })
  })

  const pendingInvitations = invitations?.filter((i) => !i.accepted_at) ?? []

  return (
    <div className="max-w-3xl space-y-6">
      <h1 className="text-xl font-semibold">Members</h1>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Team members</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3">
          {membersLoading && <Skeleton className="h-12" />}
          {members?.map((member) => (
            <div key={member.id} className="flex items-center justify-between gap-3">
              <div className="flex items-center gap-2">
                <Avatar className="size-8">
                  <AvatarFallback>{member.user.name[0]}</AvatarFallback>
                </Avatar>
                <div className="text-sm">
                  <p className="font-medium">{member.user.name}</p>
                  <p className="text-xs text-muted-foreground">{member.user.email}</p>
                </div>
              </div>
              <div className="flex items-center gap-2">
                {canManage && member.role !== 'owner' ? (
                  <Select value={member.role} onValueChange={(role) => updateRole.mutate({ memberId: member.id, role: role as typeof ROLES[number] })}>
                    <SelectTrigger className="h-8 w-40">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      {ROLES.map((role) => (
                        <SelectItem key={role} value={role}>
                          {role.replace('_', ' ')}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                ) : (
                  <Badge variant="secondary" className="capitalize">
                    {member.role.replace('_', ' ')}
                  </Badge>
                )}
                {canManage && member.role !== 'owner' && (
                  <Button variant="ghost" size="icon" onClick={() => removeMember.mutate(member.id)}>
                    <Trash2 className="size-4 text-muted-foreground" />
                  </Button>
                )}
              </div>
            </div>
          ))}
        </CardContent>
      </Card>

      {canManage && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Invite a teammate</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            {inviteMember.isError && (
              <Alert variant="destructive">
                <AlertDescription>{apiErrorMessage(inviteMember.error)}</AlertDescription>
              </Alert>
            )}
            <Form {...form}>
              <form onSubmit={onInvite} className="flex flex-col gap-2 sm:flex-row sm:items-end">
                <FormField
                  control={form.control}
                  name="email"
                  render={({ field }) => (
                    <FormItem className="flex-1">
                      <FormLabel>Email</FormLabel>
                      <FormControl>
                        <Input type="email" placeholder="teammate@example.com" {...field} />
                      </FormControl>
                      <FormMessage />
                    </FormItem>
                  )}
                />
                <FormField
                  control={form.control}
                  name="role"
                  render={({ field }) => (
                    <FormItem>
                      <FormLabel>Role</FormLabel>
                      <Select value={field.value} onValueChange={field.onChange}>
                        <FormControl>
                          <SelectTrigger className="w-40">
                            <SelectValue />
                          </SelectTrigger>
                        </FormControl>
                        <SelectContent>
                          {ROLES.map((role) => (
                            <SelectItem key={role} value={role}>
                              {role.replace('_', ' ')}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </FormItem>
                  )}
                />
                <Button type="submit" disabled={inviteMember.isPending}>
                  {inviteMember.isPending ? 'Inviting…' : 'Invite'}
                </Button>
              </form>
            </Form>

            {pendingInvitations.length > 0 && (
              <div className="space-y-2 pt-2">
                <p className="text-xs font-medium text-muted-foreground">Pending invitations</p>
                {pendingInvitations.map((invitation) => (
                  <div key={invitation.id} className="flex items-center justify-between text-sm">
                    <span>
                      {invitation.email} <span className="text-muted-foreground">({invitation.role.replace('_', ' ')})</span>
                    </span>
                    <Button variant="ghost" size="sm" onClick={() => revokeInvitation.mutate(invitation.id)}>
                      Revoke
                    </Button>
                  </div>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      )}
    </div>
  )
}
