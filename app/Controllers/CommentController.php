<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\Comment;

/**
 * Comments (Abdelrahman Omar Mohamed): FR-7.1 to FR-7.6.
 * Editing and deleting comments goes beyond the SRS (an extension): only the author or an admin may do it.
 */
final class CommentController extends Controller
{
    public function store(int $id): void
    {
        $bug = $this->app->bugs()->find($id) ?? throw new HttpException(404, 'This bug does not exist.');
        $data = $this->validate($this->request->all(), [
            'body' => 'required|max:' . Comment::MAX_LENGTH, // FR-7.3
        ], "/bugs/$id#comments", ['body' => 'Comment']);

        $commentId = $this->app->comments()->create($bug->id, $this->user()->id, $data['body']);
        $this->app->notifications()->commentAdded($bug, $this->user()); // FR-7.6
        Flash::set('success', 'Your comment was posted.');
        $this->redirect("/bugs/$id#comment-$commentId");
    }

    public function update(int $id): void
    {
        $comment = $this->findComment($id);
        $this->authorize('comments.manage', $comment); // own comment, or admin
        $data = $this->validate($this->request->all(), [
            'body' => 'required|max:' . Comment::MAX_LENGTH,
        ], "/bugs/{$comment->bugId}#comment-$id", ['body' => 'Comment']);

        $this->app->comments()->update($comment->id, $data['body']);
        Flash::set('success', 'The comment was updated.');
        $this->redirect("/bugs/{$comment->bugId}#comment-$id");
    }

    public function destroy(int $id): void
    {
        $comment = $this->findComment($id);
        $this->authorize('comments.manage', $comment);
        $this->app->comments()->delete($comment->id);
        Flash::set('success', 'The comment was deleted.');
        $this->redirect("/bugs/{$comment->bugId}#comments");
    }

    private function findComment(int $id): Comment
    {
        return $this->app->comments()->find($id) ?? throw new HttpException(404, 'This comment does not exist.');
    }
}
