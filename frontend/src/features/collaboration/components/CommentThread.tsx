import { formatDistanceToNow } from 'date-fns'
import { useState } from 'react'
import { apiErrorMessage } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import { Textarea } from '@/components/ui/textarea'
import { useAuth } from '@/features/auth/useAuth'
import type { OrganizationRole } from '@/types/api'
import { roleAtLeast } from '@/types/api'
import type { Comment, User } from '@/types/domain'
import { useComments } from '../hooks'
import { useCreateComment, useDeleteComment, useUpdateComment } from '../mutations'

function authorName(authorId: number | null, members: User[]): string {
  if (!authorId) return 'Deleted user'
  return members.find((m) => m.id === authorId)?.name ?? `User ${authorId}`
}

function CommentItem({
  comment,
  members,
  issueId,
  myRole,
  reply,
}: {
  comment: Comment
  members: User[]
  issueId: number
  myRole: OrganizationRole | null | undefined
  reply?: boolean
}) {
  const { user } = useAuth()
  const [editing, setEditing] = useState(false)
  const [body, setBody] = useState(comment.body)
  const updateComment = useUpdateComment(issueId)
  const deleteComment = useDeleteComment(issueId)

  const isAuthor = user?.id === comment.author_id
  const canDelete = isAuthor || roleAtLeast(myRole, 'admin')

  return (
    <div className={`flex gap-3 ${reply ? 'ml-10' : ''}`}>
      <Avatar className="size-7 shrink-0">
        <AvatarFallback>{authorName(comment.author_id, members)[0]}</AvatarFallback>
      </Avatar>
      <div className="flex-1 space-y-1">
        <div className="flex items-baseline gap-2">
          <span className="text-sm font-medium">{authorName(comment.author_id, members)}</span>
          <span className="text-xs text-muted-foreground">{formatDistanceToNow(new Date(comment.created_at), { addSuffix: true })}</span>
        </div>
        {editing ? (
          <div className="space-y-2">
            <Textarea value={body} onChange={(e) => setBody(e.target.value)} rows={2} />
            <div className="flex gap-2">
              <Button
                size="sm"
                onClick={() => updateComment.mutate({ commentId: comment.id, body }, { onSuccess: () => setEditing(false) })}
              >
                Save
              </Button>
              <Button size="sm" variant="ghost" onClick={() => setEditing(false)}>
                Cancel
              </Button>
            </div>
          </div>
        ) : (
          <p className="text-sm whitespace-pre-wrap">{comment.body}</p>
        )}
        {!editing && (isAuthor || canDelete) && (
          <div className="flex gap-3 text-xs text-muted-foreground">
            {isAuthor && (
              <button type="button" className="hover:text-foreground" onClick={() => setEditing(true)}>
                Edit
              </button>
            )}
            {canDelete && (
              <button
                type="button"
                className="hover:text-destructive"
                onClick={() => confirm('Delete this comment?') && deleteComment.mutate(comment.id)}
              >
                Delete
              </button>
            )}
          </div>
        )}
      </div>
    </div>
  )
}

export function CommentThread({
  issueId,
  members,
  myRole,
}: {
  issueId: number
  members: User[]
  myRole: OrganizationRole | null | undefined
}) {
  const { data: comments, isLoading } = useComments(issueId)
  const createComment = useCreateComment(issueId)
  const [newComment, setNewComment] = useState('')
  const [replyTo, setReplyTo] = useState<number | null>(null)
  const [replyBody, setReplyBody] = useState('')

  const roots = comments?.filter((c) => !c.parent_comment_id) ?? []
  const repliesFor = (parentId: number) => comments?.filter((c) => c.parent_comment_id === parentId) ?? []

  const submitComment = () => {
    if (!newComment.trim()) return
    createComment.mutate({ body: newComment }, { onSuccess: () => setNewComment('') })
  }

  const submitReply = (parentId: number) => {
    if (!replyBody.trim()) return
    createComment.mutate({ body: replyBody, parent_comment_id: parentId }, { onSuccess: () => { setReplyBody(''); setReplyTo(null) } })
  }

  return (
    <div className="space-y-4">
      {createComment.isError && (
        <Alert variant="destructive">
          <AlertDescription>{apiErrorMessage(createComment.error)}</AlertDescription>
        </Alert>
      )}

      {isLoading && <p className="text-sm text-muted-foreground">Loading comments…</p>}

      {!isLoading && roots.length === 0 && <p className="text-sm text-muted-foreground">No comments yet.</p>}

      <div className="space-y-4">
        {roots.map((comment) => (
          <div key={comment.id} className="space-y-3">
            <CommentItem comment={comment} members={members} issueId={issueId} myRole={myRole} />
            {repliesFor(comment.id).map((reply) => (
              <CommentItem key={reply.id} comment={reply} members={members} issueId={issueId} myRole={myRole} reply />
            ))}
            <div className="ml-10">
              {replyTo === comment.id ? (
                <div className="space-y-2">
                  <Textarea value={replyBody} onChange={(e) => setReplyBody(e.target.value)} rows={2} placeholder="Write a reply…" />
                  <div className="flex gap-2">
                    <Button size="sm" onClick={() => submitReply(comment.id)} disabled={createComment.isPending}>
                      Reply
                    </Button>
                    <Button size="sm" variant="ghost" onClick={() => setReplyTo(null)}>
                      Cancel
                    </Button>
                  </div>
                </div>
              ) : (
                <button type="button" className="text-xs text-muted-foreground hover:text-foreground" onClick={() => setReplyTo(comment.id)}>
                  Reply
                </button>
              )}
            </div>
          </div>
        ))}
      </div>

      <div className="space-y-2 border-t pt-4">
        <Textarea
          value={newComment}
          onChange={(e) => setNewComment(e.target.value)}
          rows={3}
          placeholder="Add a comment…"
        />
        <Button size="sm" onClick={submitComment} disabled={createComment.isPending || !newComment.trim()}>
          {createComment.isPending ? 'Posting…' : 'Comment'}
        </Button>
      </div>
    </div>
  )
}
