# Backend

The assignment is to build a Twitter-like API with **Laravel**.
The API covers users, posts, comments, likes and media uploads, plus a few requirements that go beyond plain CRUD.

Your API should work with any client (website, mobile app).
Endpoints should return everything a client needs, for example the author's name and avatar next to each post or comment.

Structure the code as you would in a large codebase that several developers maintain for years.
We do not prescribe an architecture; we want to see the one you choose and why.

## Requirements

### Data structure

We do not provide a data structure; designing it is part of the assignment.
Apart from the requirements below, you are free to name your objects and choose what data they hold.

Pictures are uploaded through the API (see [Media](#media)); videos are stored as URLs.

### Authentication

Users must register and log in before accessing any content.
You are free to choose the authentication mechanism.

### Users

- Register and log in.
- A public profile for each user that shows their posts, the posts they liked and their comments.

### Posts

Users can see all posts of all users on the platform.

Posts have three types, each with its own fields:

- text
- picture (+ text)
- video (+ text)

You may not use a single table that holds the columns of every type.
Choose how to model the types and explain your choice.

Only the author can delete a post.
Decide what happens to a post's comments, likes and files when the post is deleted, and document it.

#### Timeline

- The endpoint that lists all posts must be paginated.
- It must support searching posts by their text, including fuzzy search.<sup>[1]</sup>
  Choose the approach and explain its limits.
- Each post in the list includes its author and its number of likes.

#### Polling

We want a performant endpoint for polling new posts, so a client can show newly created posts
without reloading the timeline. The endpoint needs to know which posts are new for the client that is polling.

### Media

- Picture posts upload their image through the API. Video posts keep a video URL.
- Validate the files you accept, and explain the limits you chose.
- Store files through a configurable storage. The project must work with the local disk out of the box,
  and switching to an S3-compatible storage must only need configuration.
- After an upload, generate thumbnails asynchronously. Until they are ready, the post exposes its processing state
  (for example pending, ready or failed), so a client knows what to show.
- Decide what happens when processing fails, and document it.

### Bulk delete (bonus)

This part is optional.

Users can delete several of their own posts in one request, together with their files.
Explain how you handle partial failures, and how you keep the database and the storage consistent.

### Likes

- Users can like and unlike a post.
- A user can like a post only once, even when several requests arrive at the same time.

### Comments

- Users can place text comments on posts, visible to everyone.
- Only the author can delete a comment.
- Placing a comment sends an email notification to the owner of the post.
  The email must be sent outside the request: the API user should not wait for it.

### Authorization

Decide how the API responds when a user tries to act on a resource they do not own,
and apply it consistently.

## Quality

- Tests are required. Choose what to test and at which level, and be ready to explain why.
- Document the API (OpenAPI, a Postman/Insomnia collection, or similar).

## Using AI

You may use AI tools. We work with them every day.

If you do, include the trail of how you used them, for example:

- plans, design notes or decision records produced along the way;
- agent or project instruction files (`CLAUDE.md`, `AGENTS.md`, …), custom skills or agents;
- a short summary of your sessions and the prompts that mattered.

Using AI does not count against you. Not being able to explain your own code does.

## Delivery

- A private Git repository shared with us, with your **real commit history** (please do not squash it into one commit).
- A README that covers:
  - how to run the project and the tests;
  - your main design decisions and their trade-offs;
  - what you left out and what you would do with more time.

After the delivery, we will go through your solution together in a call.

## What we look at

- Correctness: the API does what is asked, including the edge cases.
- Design: how you structure the code and the data, and how you justify it.
- Tests and code quality.
- Performance where it matters.
- How clearly you explain your decisions.

[1]: https://en.wikipedia.org/wiki/Approximate_string_matching
