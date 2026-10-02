<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Modules\Comment\Application\Command\PlaceComment;
use Modules\Comment\Application\Command\PlaceCommentHandler;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Like\Application\Command\LikePostHandler;
use Modules\Post\Application\Command\CreatePost;
use Modules\Post\Application\Command\CreatePostHandler;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Demo content created through the real use cases, so counters, thumbnails and notifications behave exactly as in use.
 * Sign in as demo@example.com with the password "password".
 */
class DemoSeeder extends Seeder
{
    private const VIDEOS = [
        'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'https://youtu.be/9bZkp7q19f0',
        'https://vimeo.com/76979871',
    ];

    public function run(CreatePostHandler $posts, LikePostHandler $likes, PlaceCommentHandler $comments): void
    {
        $demo = UserModel::factory()
            ->create([
                'name' => 'Demo User',
                'username' => 'demo',
                'email' => 'demo@example.com',
                'bio' => 'Trying things out.',
            ]);
        $users = [$demo, ...UserModel::factory()->count(5)->create()->all()];

        /** @var list<PostId> $postIds */
        $postIds = [];

        foreach ($users as $index => $user) {
            $author = UserId::fromString($user->id);

            $postIds[] = $posts->handle(new CreatePost('text', fake()->realText(160), null, null), $author);
            $postIds[] = $posts->handle(
                new CreatePost('video', fake()->sentence(), self::VIDEOS[$index % count(self::VIDEOS)], null),
                $author
            );
            $postIds[] = $posts->handle(new CreatePost('picture', fake()->sentence(), null, $this->picture()), $author);
            $postIds[] = $posts->handle(new CreatePost('text', fake()->realText(100), null, null), $author);
        }

        foreach ($users as $user) {
            foreach (fake()->randomElements($postIds, 6) as $postId) {
                $likes->handle($postId, UserId::fromString($user->id));
            }
        }

        foreach (fake()->randomElements($postIds, 8) as $postId) {
            $comments->handle(
                $postId,
                new PlaceComment(fake()->realText(80)),
                UserId::fromString(fake()->randomElement($users)->id)
            );
        }
    }

    /**
     * A colourful JPEG made with GD, as if a client had uploaded it.
     */
    private function picture(): UploadedFile
    {
        $width = 1200;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);
        $background = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
        imagefill($image, 0, 0, (int) $background);

        foreach (range(1, 6) as $shape) {
            $colour = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
            imagefilledellipse(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(100, 600),
                random_int(100, 600),
                (int) $colour
            );
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'demo').'.jpg';
        imagejpeg($image, $path, 85);

        return new UploadedFile($path, 'demo.jpg', 'image/jpeg', null, test: true);
    }
}
