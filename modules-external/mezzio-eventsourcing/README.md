# ssmiff/mezzio-eventsourcing

This module integrates [patchlevel/event-sourcing](https://github.com/patchlevel/event-sourcing) with Mezzio.

## Installation

```bash
$ composer require ssmiff/mezzio-eventsourcing
```

## Configuration

There are a few things you need to do to get this module working.

You need to include `Ssmiff\Mezzio\EventSourcing\ConfigProvider::class` in your `config/config.php`.

For developing locally where there are no workers, you should add the middleware `Ssmiff\Mezzio\EventSourcing\EventSourcingMiddleware::class` in your `config/pipeline.php`.

Before any of the stores will work, the service `Ssmiff\Mezzio\EventSourcing\ExistingDoctrineConnection::class` should be implemented in your application.
